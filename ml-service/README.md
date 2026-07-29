# Health Screening Inference Service

FastAPI microservice used by Capstone-Web for **AI-assisted health screening**.

## Quick start (mock mode)

```bash
cd ml-service
python -m venv .venv

# Windows
.venv\Scripts\activate

pip install -r requirements.txt
uvicorn app:app --host 127.0.0.1 --port 8600
```

Check health:

```bash
curl http://127.0.0.1:8600/health
```

Predict:

```bash
curl -X POST http://127.0.0.1:8600/predict -F "image=@sample.jpg"
```

Without `model/poultry_disease_model.keras`, responses use a **deterministic mock** based on the image hash. That is enough to demo the full Laravel → Python → UI flow.

## Using a real model

1. Train MobileNetV2 / EfficientNet-B0 on the poultry fecal-image dataset (see study doc in `docs/disease-detection-module.md`).
2. Save as `model/poultry_disease_model.keras`.
3. Install TensorFlow (`pip install tensorflow`) and restart uvicorn.
4. `/health` should report `"mode": "keras"`.

Class order **must** match training:

`cocci`, `healthy`, `ncd`, `salmo`

## Contract

`POST /predict` multipart field `image` → JSON:

```json
{
  "label": "cocci",
  "confidence": 87.5,
  "probabilities": { "cocci": 87.5, "healthy": 5.0, "ncd": 4.0, "salmo": 3.5 },
  "model_version": "v1.0-mock"
}
```
