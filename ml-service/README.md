# Health Screening Inference Service

FastAPI microservice used by Capstone-Web for **AI-assisted health screening**.

The trained model **`model/poultry_disease_model.keras`** is included in the repository.  
Use **Python 3.10–3.12** (TensorFlow does not support 3.13+ yet).

## Quick start (Windows)

```powershell
cd ml-service
.\setup-windows.ps1
.\.venv\Scripts\uvicorn.exe app:app --host 127.0.0.1 --port 8600
```

Or manually:

```powershell
cd ml-service
py -3.12 -m venv .venv
.\.venv\Scripts\activate
pip install -r requirements.txt
uvicorn app:app --host 127.0.0.1 --port 8600
```

Check health (should show `"mode": "keras"` when the model loaded):

```powershell
curl http://127.0.0.1:8600/health
```

Predict:

```powershell
curl -X POST http://127.0.0.1:8600/predict -F "image=@sample.jpg"
```

## Mock fallback

If TensorFlow is missing or the model fails to load, `/health` reports `"mode": "mock"`  
and may include `model_load_error`. The service still runs for demos using a deterministic mock.

Without `model/poultry_disease_model.keras`, responses always use mock mode.

## Laravel integration

Set in `.env`:

```
DISEASE_DETECTION_URL=http://127.0.0.1:8600
```

Laravel calls `POST /predict` when a manager or flockman uploads a screening photo.

## Class order (must match training)

`cocci`, `healthy`, `ncd`, `salmo`

## Contract

`POST /predict` multipart field `image` → JSON:

```json
{
  "label": "cocci",
  "confidence": 87.5,
  "probabilities": { "cocci": 87.5, "healthy": 5.0, "ncd": 4.0, "salmo": 3.5 },
  "model_version": "v1.0-keras"
}
```
