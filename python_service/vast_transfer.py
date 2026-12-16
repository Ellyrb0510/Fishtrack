from http.client import HTTPSConnection
from pathlib import Path
from typing import Mapping
from urllib.error import HTTPError, URLError
from urllib.parse import urlsplit
from urllib.request import Request, urlopen


MAX_VIDEO_BYTES = 2 * 1024 * 1024 * 1024
TRANSFER_CHUNK_BYTES = 1024 * 1024
ALLOWED_UPLOAD_HEADERS = {
    "content-type",
    "x-amz-acl",
    "x-amz-content-sha256",
    "x-amz-date",
    "x-amz-security-token",
}


class RemoteTransferError(RuntimeError):
    pass


def download_r2_object(url: str, destination: Path) -> None:
    _validated_r2_url(url)
    destination.parent.mkdir(parents=True, exist_ok=True)
    bytes_written = 0

    try:
        with urlopen(Request(url, method="GET"), timeout=120) as response:
            content_length = response.headers.get("Content-Length")
            if content_length is not None and int(content_length) > MAX_VIDEO_BYTES:
                raise RemoteTransferError("The source video exceeds the supported size.")

            with destination.open("wb") as output_file:
                while chunk := response.read(TRANSFER_CHUNK_BYTES):
                    bytes_written += len(chunk)
                    if bytes_written > MAX_VIDEO_BYTES:
                        raise RemoteTransferError("The source video exceeds the supported size.")
                    output_file.write(chunk)
    except (HTTPError, URLError, TimeoutError, OSError, ValueError) as exception:
        destination.unlink(missing_ok=True)
        if isinstance(exception, RemoteTransferError):
            raise
        raise RemoteTransferError("The source video could not be downloaded from R2.") from exception

    if bytes_written == 0:
        destination.unlink(missing_ok=True)
        raise RemoteTransferError("The source video downloaded from R2 was empty.")


def upload_r2_object(url: str, source: Path, headers: Mapping[str, str]) -> None:
    parsed_url = _validated_r2_url(url)
    request_path = parsed_url.path or "/"
    if parsed_url.query:
        request_path = f"{request_path}?{parsed_url.query}"

    safe_headers: dict[str, str] = {}
    for name, value in headers.items():
        normalized_name = name.lower()
        if normalized_name == "host":
            continue
        if normalized_name not in ALLOWED_UPLOAD_HEADERS:
            raise RemoteTransferError("The R2 upload request included an unsupported header.")
        if "\r" in value or "\n" in value:
            raise RemoteTransferError("The R2 upload request included an invalid header.")
        safe_headers[name] = value

    file_size = source.stat().st_size
    connection = HTTPSConnection(parsed_url.hostname, parsed_url.port or 443, timeout=120)

    try:
        connection.putrequest("PUT", request_path)
        connection.putheader("Content-Length", str(file_size))
        for name, value in safe_headers.items():
            connection.putheader(name, value)
        connection.endheaders()

        with source.open("rb") as input_file:
            while chunk := input_file.read(TRANSFER_CHUNK_BYTES):
                connection.send(chunk)

        response = connection.getresponse()
        response.read(4096)
        if not 200 <= response.status < 300:
            raise RemoteTransferError("An analysis result could not be uploaded to R2.")
    except (OSError, TimeoutError) as exception:
        raise RemoteTransferError("An analysis result could not be uploaded to R2.") from exception
    finally:
        connection.close()


def _validated_r2_url(url: str):
    try:
        parsed_url = urlsplit(url)
    except ValueError as exception:
        raise RemoteTransferError("The temporary R2 URL is invalid.") from exception

    hostname = parsed_url.hostname or ""
    if (
        parsed_url.scheme != "https"
        or not hostname.endswith(".r2.cloudflarestorage.com")
        or parsed_url.username is not None
        or parsed_url.password is not None
        or parsed_url.fragment
    ):
        raise RemoteTransferError("The temporary URL is not a valid Cloudflare R2 URL.")

    return parsed_url
