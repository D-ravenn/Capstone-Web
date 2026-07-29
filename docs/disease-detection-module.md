# Chicken Disease Detection Module — Study Guide

**Status:** Implemented (advisory health screening)  
**Applies to:** Laravel (`Capstone-Web`) + Python FastAPI (`ml-service/`)

Use this document to understand **how the module is built** and **how a request flows** from upload to result.

---

## 1. What it is (and is not)

| It is | It is not |
|---|---|
| AI-assisted **health screening** | Veterinary **diagnosis** |
| Possible indication + confidence | A statement that a bird “has” a disease |
| Advisory text + disclaimer | Treatment or medicine recommendations |
| Linked to house/batch for ops review | An autonomous farm decision |

Every saved result includes `DiseaseDetection::DISCLAIMER` and advisory notes that end with consulting a veterinarian. This matches `PRODUCT_GUIDELINES.md`.

**Classes** (standard poultry fecal-image set):

- `cocci` → Coccidiosis  
- `ncd` → Newcastle Disease  
- `salmo` → Salmonella  
- `healthy` → Healthy  

---

## 2. End-to-end flow

```mermaid
sequenceDiagram
    participant User as Manager_or_Flockman
    participant Web as Laravel_Web_or_API
    participant Img as DiseaseDetectionImageService
    participant Det as DiseaseDetectionService
    participant DB as disease_detections
    participant ML as FastAPI_ml_service
    participant N as NotificationService

    User->>Web: Upload image + optional house/batch
    Web->>Img: Validate and optimize (2MB, resize)
    Img->>DB: Store file on public disk
    Web->>Det: detect()
    Det->>DB: Create row status=pending
    Det->>ML: POST /predict multipart image
    alt Success
        ML-->>Det: label, confidence, probabilities
        Det->>DB: status=completed + advisory notes
        opt Non-healthy and confidence >= threshold
            Det->>N: DiseaseScreeningAlert
        end
    else Service down or bad payload
        Det->>DB: status=failed (image kept)
    end
    Det-->>User: Result page or JSON
```

**Key idea:** the photo is always saved first. If Python is down, status becomes `failed` and the user can **Retry** without re-uploading.

---

## 3. File map (study checklist)

### Laravel

| File | Job |
|---|---|
| `app/Enums/DiseaseDetectionStatus.php` | `pending` / `completed` / `failed` |
| `app/Enums/NotificationType.php` | Adds `DiseaseScreeningAlert` |
| `app/Models/DiseaseDetection.php` | Eloquent model, disclaimer, label display names, file cleanup |
| `database/migrations/2026_07_28_100000_create_disease_detections_table.php` | Table schema |
| `app/Services/DiseaseDetectionImageService.php` | Validate mime/size; GD resize; store under `disease-detection/Y/m` |
| `app/Services/DiseaseDetectionService.php` | Orchestrates store → HTTP predict → persist → notify |
| `app/Http/Requests/StoreDiseaseDetectionRequest.php` | Validation + flockman batch ACL |
| `app/Http/Controllers/Api/DiseaseDetectionController.php` | Mobile/API endpoints |
| `app/Http/Controllers/Web/DiseaseDetectionController.php` | Web pages (blocks flockmen) |
| `app/Http/Resources/DiseaseDetectionResource.php` | JSON shape for API |
| `resources/views/web/disease-detection/*` | Index, create, show |
| `config/services.php` | `disease_detection.url`, alert threshold |
| `tests/Feature/DiseaseDetectionTest.php` | Feature coverage with `Http::fake` |

### Python

| File | Job |
|---|---|
| `ml-service/app.py` | FastAPI `/predict` + `/health` |
| `ml-service/requirements.txt` | Dependencies |
| `ml-service/model/` | Drop `poultry_disease_model.keras` here (optional) |
| `ml-service/README.md` | How to run the service |

---

## 4. Database schema

Table: `disease_detections`

| Column | Meaning |
|---|---|
| `poultry_house_id` / `poultry_batch_id` | Optional operational context |
| `uploaded_by` | Who submitted the photo |
| `image_path`, `original_name`, `mime_type`, `file_size` | Stored media metadata |
| `status` | `pending` → `completed` or `failed` |
| `predicted_label` | `cocci` / `ncd` / `salmo` / `healthy` |
| `confidence` | Top-class % (0–100) |
| `probabilities` | JSON full class breakdown |
| `model_version` | e.g. `v1.0-mock` or `v1.0-keras` |
| `advisory_notes` | Human-readable advisory sentence |
| `disclaimer` | Fixed legal/product disclaimer |

When a row is deleted, the model `booted` hook deletes the file from the `public` disk.

---

## 5. Image pipeline

Mirrored from mortality photos (`MortalityImageService`):

1. Reject if > 2 MB or mime/extension not JPG/PNG/WebP  
2. Directory: `storage/app/public/disease-detection/YYYY/MM/`  
3. Filename: `screening_{uuid}.ext`  
4. If GD is available: resize to fit 1920×1080, re-encode  
5. Return path + mime + size to the detection service  

Web and API both use the same service — one pipeline, two entry points.

---

## 6. Inference contract

Laravel posts to:

`{DISEASE_DETECTION_URL}/predict`  
Default: `http://127.0.0.1:8600/predict`

**Request:** multipart field name `image`  
**Success JSON:**

```json
{
  "label": "cocci",
  "confidence": 87.5,
  "probabilities": {
    "cocci": 87.5,
    "healthy": 5.0,
    "ncd": 4.0,
    "salmo": 3.5
  },
  "model_version": "v1.0-mock"
}
```

Confidence in the API is already a **percentage** (0–100). Laravel stores it as-is.

### Mock vs real model

- **No `.keras` file:** FastAPI hashes the image bytes and returns deterministic class probabilities (`model_version: v1.0-mock`). Good for demos and local study.
- **With model file + TensorFlow:** loads Keras, runs real inference (`v1.0-keras`).

---

## 7. Advisory text and notifications

### Advisory notes

Built in `DiseaseDetectionService::buildAdvisoryNotes()`:

- Healthy → “consistent with a Healthy appearance… consult a veterinarian if clinical signs appear.”
- Other → “consistent with signs of {Label} ({confidence}%). Advisory only — consult a veterinarian…”

Never names medicines or treatment plans.

### Alerts

If `predicted_label !== healthy` **and** `confidence >= DISEASE_DETECTION_ALERT_THRESHOLD` (default 70):

- Notify managers + secretaries via `NotificationType::DiseaseScreeningAlert`
- Priority: **Critical** if confidence ≥ 85, else **Warning**
- Sidebar badge key: `disease` (Monitoring → Health Screening)

---

## 8. Roles and routes

### Web (managers / secretaries)

| Method | Route | Name |
|---|---|---|
| GET | `/disease-detection` | `web.disease-detection.index` |
| GET | `/disease-detection/create` | `web.disease-detection.create` |
| POST | `/disease-detection` | `web.disease-detection.store` |
| GET | `/disease-detection/{id}` | `web.disease-detection.show` |
| POST | `/disease-detection/{id}/retry` | `web.disease-detection.retry` |

Flockmen hitting web routes are logged out (`BlocksFlockmanAccess`) — they use the mobile API.

### API (`auth:sanctum` + `active`)

| Method | Path | Who |
|---|---|---|
| GET | `/api/disease-detections` | Any authenticated role |
| GET | `/api/disease-detections/{id}` | Any authenticated role |
| POST | `/api/disease-detections` | manager, flockman |
| POST | `/api/disease-detections/{id}/retry` | manager, flockman |

---

## 9. How to run locally

### A. Laravel

```bash
# from Capstone-Web
php artisan migrate
# ensure .env has:
# DISEASE_DETECTION_URL=http://127.0.0.1:8600
# DISEASE_DETECTION_ALERT_THRESHOLD=70
php artisan storage:link   # if not already linked
```

Log in as Farm Manager → sidebar **Monitoring → Health Screening**.

### B. Python service

```bash
cd ml-service
python -m venv .venv
.venv\Scripts\activate
pip install -r requirements.txt
uvicorn app:app --host 127.0.0.1 --port 8600
```

Verify:

```bash
curl http://127.0.0.1:8600/health
```

### C. Tests (no Python needed)

```bash
php artisan test --filter=DiseaseDetectionTest
```

Tests use `Storage::fake('public')` and `Http::fake()` so the real ML process is not required.

---

## 10. Training a real model (outside day-to-day coding)

1. Download the poultry fecal-image dataset (Kaggle / Zenodo).  
2. Fine-tune MobileNetV2 or EfficientNet-B0 (224×224, ImageNet weights).  
3. Report accuracy, per-class precision/recall, confusion matrix for your thesis.  
4. Save `poultry_disease_model.keras` into `ml-service/model/`.  
5. `pip install tensorflow` and restart uvicorn.  
6. Confirm `/health` shows `"mode": "keras"`.

Sketch:

```python
base = tf.keras.applications.MobileNetV2(
    include_top=False, weights="imagenet", input_shape=(224, 224, 3)
)
base.trainable = False
model = tf.keras.Sequential([
    base,
    tf.keras.layers.GlobalAveragePooling2D(),
    tf.keras.layers.Dropout(0.2),
    tf.keras.layers.Dense(4, activation="softmax"),
])
# train, then:
model.save("poultry_disease_model.keras")
```

Class index order **must** stay: `cocci`, `healthy`, `ncd`, `salmo`.

---

## 11. Defense talking points

- **“Doesn’t AI diagnose diseases?”** — No. The UI and stored text say screening / possible indication / consult a vet. Guidelines prohibit diagnosis and treatment advice.
- **“What if the ML service is offline?”** — Upload still succeeds; status is `failed`; Retry calls `/predict` again.
- **“How was the model validated?”** — Hold-out test metrics + confusion matrix (when using a real trained model). Mock mode is for integration demos only.
- **“Why a separate Python service?”** — Keeps TensorFlow out of PHP; same pattern many production systems use (Laravel orchestrates, Python infers).

---

## 12. Optional next steps (not in v1)

- Queue the HTTP call (`AnalyzeDiseaseImage` job) so uploads return instantly  
- TFLite on Flutter for offline field screening, then sync results  
- Dashboard widget: screenings this week / non-healthy flags  
