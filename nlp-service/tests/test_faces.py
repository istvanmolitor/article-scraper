import base64

import cv2
import numpy as np
from fastapi.testclient import TestClient

from app.main import app


def _encode_blank_image() -> str:
    image = np.zeros((100, 100, 3), dtype=np.uint8)
    success, encoded = cv2.imencode(".jpg", image)
    assert success
    return base64.b64encode(encoded.tobytes()).decode("ascii")


def test_reports_no_face_for_a_blank_image() -> None:
    with TestClient(app) as client:
        response = client.post(
            "/v1/detect-faces",
            json={"image_base64": _encode_blank_image()},
        )

    assert response.status_code == 200
    data = response.json()
    assert data["has_face"] is False
    assert data["faces"] == []
