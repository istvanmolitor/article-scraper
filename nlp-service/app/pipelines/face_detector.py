import cv2
import numpy as np
from numpy.typing import NDArray

from app.config import settings

_INPUT_SIZE = 300
_MEAN = (104.0, 177.0, 123.0)


def load_net() -> cv2.dnn_Net:
    return cv2.dnn.readNetFromCaffe(settings.face_model_config_path, settings.face_model_weights_path)


def detect_faces(net: cv2.dnn_Net, image_bytes: bytes) -> list[bytes]:
    buffer: NDArray[np.uint8] = np.frombuffer(image_bytes, dtype=np.uint8)
    image = cv2.imdecode(buffer, cv2.IMREAD_COLOR)

    if image is None:
        return []

    height, width = image.shape[:2]

    blob = cv2.dnn.blobFromImage(
        cv2.resize(image, (_INPUT_SIZE, _INPUT_SIZE)),
        scalefactor=1.0,
        size=(_INPUT_SIZE, _INPUT_SIZE),
        mean=_MEAN,
    )
    net.setInput(blob)
    detections = net.forward()

    crops: list[bytes] = []

    for i in range(detections.shape[2]):
        confidence = float(detections[0, 0, i, 2])
        if confidence < settings.face_confidence_threshold:
            continue

        box = detections[0, 0, i, 3:7] * np.array([width, height, width, height])
        x1, y1, x2, y2 = box.astype(int)

        x1, y1 = max(x1, 0), max(y1, 0)
        x2, y2 = min(x2, width), min(y2, height)

        if x2 <= x1 or y2 <= y1:
            continue

        success, encoded = cv2.imencode(".jpg", image[y1:y2, x1:x2])
        if success:
            crops.append(encoded.tobytes())

    return crops
