from fastapi.testclient import TestClient

from app.main import app


def test_analyzes_hungarian_text() -> None:
    with TestClient(app) as client:
        response = client.post(
            "/v1/analyze",
            json={"text": "Orbán Viktor Budapesten tartott sajtótájékoztatót a kormány programjáról."},
        )

    assert response.status_code == 200
    data = response.json()
    assert data["language"] == "hu"
    assert data["analysis"] is not None
    assert len(data["analysis"]["keywords"]) > 0


def test_skips_analysis_for_non_hungarian_text() -> None:
    with TestClient(app) as client:
        response = client.post(
            "/v1/analyze",
            json={"text": "The government announced a new policy today in London."},
        )

    assert response.status_code == 200
    data = response.json()
    assert data["language"] != "hu"
    assert data["analysis"] is None
