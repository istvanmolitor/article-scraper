import base64

from fastapi import APIRouter, Request

from app.pipelines import face_detector
from app.schemas import DetectFacesRequest, DetectFacesResponse, FaceImage

router = APIRouter(prefix="/v1")


@router.post("/detect-faces", response_model=DetectFacesResponse)
def detect_faces(payload: DetectFacesRequest, request: Request) -> DetectFacesResponse:
    image_bytes = base64.b64decode(payload.image_base64)
    crops = face_detector.detect_faces(request.app.state.face_net, image_bytes)

    return DetectFacesResponse(
        has_face=len(crops) > 0,
        faces=[FaceImage(image_base64=base64.b64encode(crop).decode("ascii")) for crop in crops],
    )
