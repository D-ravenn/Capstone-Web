"""
AI-assisted poultry health screening inference service.

Loads a trained Keras model when available; otherwise uses a deterministic
mock classifier so demos and local development still work end-to-end.
"""

from __future__ import annotations

import hashlib
import io
import os
from pathlib import Path
from typing import Any

import numpy as np
from fastapi import FastAPI, File, UploadFile
from fastapi.responses import JSONResponse
from PIL import Image

CLASSES = ["cocci", "healthy", "ncd", "salmo"]
MODEL_PATH = Path(__file__).resolve().parent / "model" / "poultry_disease_model.keras"
INPUT_SIZE = (224, 224)

app = FastAPI(
    title="Riamel Health Screening Inference",
    description="Advisory image screening only — not veterinary diagnosis.",
    version="1.0.0",
)

_model = None
_model_mode = "mock"
_model_load_error: str | None = None


def _try_load_model() -> None:
    global _model, _model_mode, _model_load_error
    _model_load_error = None
    if not MODEL_PATH.exists():
        _model = None
        _model_mode = "mock"
        return
    try:
        import tensorflow as tf  # type: ignore

        _model = tf.keras.models.load_model(MODEL_PATH)
        _model_mode = "keras"
    except Exception as exc:  # noqa: BLE001
        _model = None
        _model_mode = "mock"
        _model_load_error = str(exc)


_try_load_model()


def _preprocess(image_bytes: bytes) -> np.ndarray:
    img = Image.open(io.BytesIO(image_bytes)).convert("RGB").resize(INPUT_SIZE)
    arr = np.asarray(img, dtype=np.float32) / 255.0
    return np.expand_dims(arr, axis=0)


def _mock_probabilities(image_bytes: bytes) -> np.ndarray:
    """Deterministic pseudo-probabilities from image content hash."""
    digest = hashlib.sha256(image_bytes).digest()
    raw = np.array([digest[i] for i in range(4)], dtype=np.float64) + 1.0
    probs = raw / raw.sum()
    # Emphasize the top class slightly for clearer demos.
    top = int(np.argmax(probs))
    probs = probs * 0.55
    probs[top] += 0.45
    return probs / probs.sum()


def _predict_probs(image_bytes: bytes) -> tuple[np.ndarray, str]:
    x = _preprocess(image_bytes)
    if _model is not None:
        preds = _model.predict(x, verbose=0)[0]
        return np.asarray(preds, dtype=np.float64), "v1.0-keras"
    return _mock_probabilities(image_bytes), "v1.0-mock"


@app.get("/health")
def health() -> dict[str, Any]:
    payload: dict[str, Any] = {
        "status": "ok",
        "mode": _model_mode,
        "classes": CLASSES,
        "model_path_exists": MODEL_PATH.exists(),
    }
    if _model_load_error:
        payload["model_load_error"] = _model_load_error
    return payload


@app.post("/predict")
async def predict(image: UploadFile = File(...)) -> JSONResponse:
    if not image.content_type or not image.content_type.startswith("image/"):
        return JSONResponse(
            status_code=422,
            content={"detail": "Upload must be an image file."},
        )

    data = await image.read()
    if not data:
        return JSONResponse(status_code=422, content={"detail": "Empty image upload."})

    try:
        probs, version = _predict_probs(data)
    except Exception as exc:  # noqa: BLE001
        return JSONResponse(
            status_code=500,
            content={"detail": f"Failed to process image: {exc}"},
        )

    idx = int(np.argmax(probs))
    label = CLASSES[idx]
    confidence = round(float(probs[idx]) * 100, 2)
    probabilities = {
        c: round(float(p) * 100, 2) for c, p in zip(CLASSES, probs, strict=True)
    }

    return JSONResponse(
        {
            "label": label,
            "confidence": confidence,
            "probabilities": probabilities,
            "model_version": version,
            "disclaimer": (
                "Advisory health screening only. Consult a veterinarian "
                "for confirmation. Not a diagnosis."
            ),
        }
    )


if __name__ == "__main__":
    import uvicorn

    port = int(os.environ.get("PORT", "8600"))
    uvicorn.run("app:app", host="127.0.0.1", port=port, reload=True)
