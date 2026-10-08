import os
import base64
import binascii
import numpy as np
import cv2
from PIL import Image
import io
import re
import uuid
import threading

try:
    import face_recognition
except ImportError as exc:
    raise ImportError(
        "Pustaka face_recognition wajib dipasang. Jalankan: pip install -r requirements.txt"
    ) from exc

class PythonFaceService:
    # confidence = 1 - distance, so a 60% minimum corresponds to distance <= 0.40.
    MATCH_THRESHOLD = 0.4

    def __init__(self, base_dir):
        self.base_dir = base_dir
        self.embeddings_dir = os.path.join(base_dir, 'embeddings')
        self.known_faces_dir = os.path.join(base_dir, 'known_faces')
        self._embedding_cache = {}
        self._embedding_cache_lock = threading.RLock()

        os.makedirs(self.embeddings_dir, exist_ok=True)
        os.makedirs(self.known_faces_dir, exist_ok=True)

    def base64_to_cv2(self, base64_string):
        """Convert Base64 image string to OpenCV BGR format image."""
        if not isinstance(base64_string, str) or not base64_string:
            raise ValueError("Image harus berupa string Base64 yang tidak kosong.")
        if ',' in base64_string:
            base64_string = base64_string.split(',')[1]
        if len(base64_string) > 2_000_000:
            raise ValueError("Ukuran foto melebihi batas 1,5 MB.")
        img_bytes = base64.b64decode(base64_string, validate=True)
        if len(img_bytes) > 1_500_000:
            raise ValueError("Ukuran foto melebihi batas 1,5 MB.")
        with Image.open(io.BytesIO(img_bytes)) as source:
            width, height = source.size
            if width < 1 or height < 1 or width > 4000 or height > 4000 or width * height > 12_000_000:
                raise ValueError("Dimensi foto melebihi batas yang diizinkan.")
            img_pil = source.convert('RGB')
        img_np = np.array(img_pil)
        # Convert RGB to BGR for OpenCV
        return cv2.cvtColor(img_np, cv2.COLOR_RGB2BGR)

    def extract_face_encoding(self, cv2_img):
        """Return one face encoding; reject frames with zero or multiple faces."""
        encoding, _message = self._extract_single_face_encoding(cv2_img)
        return encoding

    def _extract_single_face_encoding(self, cv2_img):
        """Return (encoding, error_message), requiring exactly one usable face."""
        if cv2_img is None or not isinstance(cv2_img, np.ndarray) or cv2_img.size == 0:
            return None, "Foto tidak dapat dibaca. Ambil ulang foto wajah."

        # HOG detection and descriptor extraction are expensive on full-resolution
        # phone photos. Keep enough detail for a face while bounding CPU work.
        height, width = cv2_img.shape[:2]
        longest_side = max(height, width)
        max_dimension = 640
        if longest_side > max_dimension:
            scale = max_dimension / float(longest_side)
            resized_width = max(1, int(round(width * scale)))
            resized_height = max(1, int(round(height * scale)))
            cv2_img = cv2.resize(
                cv2_img,
                (resized_width, resized_height),
                interpolation=cv2.INTER_AREA,
            )

        rgb_img = cv2.cvtColor(cv2_img, cv2.COLOR_BGR2RGB)

        locations = face_recognition.face_locations(rgb_img, model='hog')
        if not locations:
            return None, "Wajah tidak terdeteksi"
        if len(locations) > 1:
            return None, "Terdeteksi lebih dari satu wajah"

        location = locations[0]
        top, right, bottom, left = location
        if min(right - left, bottom - top) < 90:
            return None, "Wajah tidak terdeteksi dengan jelas atau terlalu jauh. Dekatkan wajah ke kamera."
        encodings = face_recognition.face_encodings(rgb_img, known_face_locations=[location])
        if not encodings:
            return None, "Wajah terdeteksi tetapi tidak dapat diproses. Atur pencahayaan dan coba lagi."
        return encodings[0], None

    def register_user(self, user_id, base64_images):
        """Add valid face samples to the user's stored face template gallery."""
        user_id = self._validated_user_id(user_id)
        if not isinstance(base64_images, list) or not 1 <= len(base64_images) <= 3:
            return {
                "success": False,
                "message": "Pendaftaran memerlukan 1 sampai 3 foto wajah."
            }

        encodings = []
        valid_images = []
        saved_samples = 0

        for idx, b64_img in enumerate(base64_images):
            try:
                cv2_img = self.base64_to_cv2(b64_img)
                encoding = self.extract_face_encoding(cv2_img)
                if encoding is not None:
                    encodings.append(self._normalize(encoding))
                    valid_images.append((idx, cv2_img))
            except Exception as e:
                print(f"Error processing image {idx} for user {user_id}: {e}")

        if len(encodings) != len(base64_images):
            return {
                "success": False,
                "message": f"Wajah yang valid hanya ditemukan pada {len(encodings)} dari {len(base64_images)} foto. Pastikan setiap foto berisi tepat satu wajah yang terlihat jelas."
            }

        # Save only photos that produced a valid face template.
        for idx, cv2_img in valid_images:
            sample_path = os.path.join(
                self.known_faces_dir,
                f"user_{user_id}_{uuid.uuid4().hex}_{idx}.jpg"
            )
            if cv2.imwrite(sample_path, cv2_img):
                saved_samples += 1

        # Store one normalized representative embedding for this user. Existing
        # template rows are folded into the new average when more photos are added.
        embedding_file = os.path.join(self.embeddings_dir, f"user_{user_id}.npy")
        templates = np.asarray(encodings, dtype=np.float32)
        if os.path.exists(embedding_file):
            try:
                existing = np.asarray(np.load(embedding_file, allow_pickle=False), dtype=np.float32)
                if existing.ndim == 1:
                    existing = existing.reshape(1, -1)
                if (existing.ndim == 2 and existing.shape[1] == templates.shape[1]
                        and np.isfinite(existing).all()):
                    templates = np.concatenate((existing, templates), axis=0)
            except (OSError, ValueError):
                pass

        representative = self._normalize(np.mean(templates, axis=0))
        with self._embedding_cache_lock:
            np.save(embedding_file, representative)
            self._embedding_cache.pop(user_id, None)

        return {
            "success": True,
            "message": f"{len(encodings)} foto wajah berhasil ditambahkan.",
            "embedding_path": embedding_file,
            "templates": 1,
            "samples_used": int(len(templates)),
            "saved_samples": saved_samples,
        }

    def verify_user(self, user_id, base64_image):
        """Compare one captured face only with the selected user's saved embedding."""
        user_id = self._validated_user_id(user_id)
        embedding_file = os.path.join(self.embeddings_dir, f"user_{user_id}.npy")

        try:
            # Fail quickly and clearly; verification never rebuilds embeddings
            # from the photo gallery and never searches other users.
            if not os.path.isfile(embedding_file):
                return {
                    "success": False,
                    "match": False,
                    "user_id": user_id,
                    "distance": None,
                    "confidence": 0.0,
                    "message": "Wajah pengguna belum terdaftar",
                }

            try:
                stored_encoding = self._load_user_embedding(user_id)
            except (OSError, ValueError) as exc:
                return {
                    "success": False,
                    "match": False,
                    "user_id": user_id,
                    "distance": None,
                    "confidence": 0.0,
                    "message": f"Data embedding wajah tidak dapat dibaca. Daftarkan ulang wajah pengguna. ({exc})",
                }

            if stored_encoding.ndim != 1 or stored_encoding.size == 0 or not np.isfinite(stored_encoding).all():
                return {
                    "success": False,
                    "match": False,
                    "user_id": user_id,
                    "distance": None,
                    "confidence": 0.0,
                    "message": "Format data embedding wajah tidak valid. Daftarkan ulang wajah pengguna.",
                }

            captured_cv2 = self.base64_to_cv2(base64_image)
            captured_encoding, face_error = self._extract_single_face_encoding(captured_cv2)
            if captured_encoding is None:
                return {
                    "success": False,
                    "match": False,
                    "user_id": user_id,
                    "distance": None,
                    "confidence": 0.0,
                    "message": face_error,
                }

            if stored_encoding.shape[0] != captured_encoding.shape[0]:
                return {
                    "success": False,
                    "match": False,
                    "user_id": user_id,
                    "distance": None,
                    "confidence": 0.0,
                    "message": "Ukuran embedding wajah tidak cocok. Daftarkan ulang foto wajah pengguna.",
                }

            captured_encoding = self._normalize(captured_encoding)
            distance = float(np.linalg.norm(stored_encoding - captured_encoding))
            match = bool(distance <= self.MATCH_THRESHOLD)
            confidence = float(max(0.0, min(1.0, 1.0 - distance)))

            return {
                "success": True,
                "match": match,
                "user_id": user_id,
                "distance": round(distance, 4),
                "confidence": round(confidence, 4),
                "message": "Verifikasi berhasil" if match else "Wajah tidak cocok",
            }
        except (ValueError, TypeError, binascii.Error, OSError) as e:
            return {
                "success": False,
                "match": False,
                "user_id": user_id,
                "distance": None,
                "confidence": 0.0,
                "message": f"Foto wajah tidak dapat diproses: {str(e)}",
            }
        except Exception as e:
            return {
                "success": False,
                "match": False,
                "user_id": user_id,
                "distance": None,
                "confidence": 0.0,
                "message": f"Error saat verifikasi: {str(e)}"
            }

    def reset_user(self, user_id):
        """Remove only the selected user's embedding and reference photos."""
        user_id = self._validated_user_id(user_id)
        embedding_file = os.path.join(self.embeddings_dir, f"user_{user_id}.npy")
        prefix = f"user_{user_id}_"
        removed = 0

        with self._embedding_cache_lock:
            if os.path.isfile(embedding_file):
                os.remove(embedding_file)
                removed += 1
            self._embedding_cache.pop(user_id, None)

        for name in os.listdir(self.known_faces_dir):
            if name.startswith(prefix) and name.lower().endswith((".jpg", ".jpeg", ".png", ".webp")):
                path = os.path.join(self.known_faces_dir, name)
                if os.path.isfile(path):
                    os.remove(path)
                    removed += 1

        return {
            "success": True,
            "message": f"Registrasi wajah direset. {removed} berkas dihapus.",
            "removed_files": removed,
        }

    def _load_user_embedding(self, user_id):
        """Load/cache only this user's embedding, reducing legacy rows to one centroid."""
        embedding_file = os.path.join(self.embeddings_dir, f"user_{user_id}.npy")
        stat = os.stat(embedding_file)
        signature = (stat.st_mtime_ns, stat.st_size)

        with self._embedding_cache_lock:
            cached = self._embedding_cache.get(user_id)
            if cached and cached[0] == signature:
                return cached[1]

            data = np.asarray(np.load(embedding_file, allow_pickle=False), dtype=np.float32)
            compact_legacy_templates = data.ndim == 2
            if data.ndim == 2 and data.shape[0] > 0:
                if not np.isfinite(data).all():
                    raise ValueError("Embedding berisi nilai yang tidak valid.")
                data = self._normalize(np.mean(data, axis=0))
            elif data.ndim == 1:
                data = self._normalize(data)
            else:
                raise ValueError("Format embedding tidak valid.")

            if data.size == 0 or not np.isfinite(data).all():
                raise ValueError("Embedding kosong atau tidak valid.")

            if compact_legacy_templates:
                # Upgrade old per-photo template matrices in place to one
                # representative vector without touching the source photos.
                np.save(embedding_file, data)
                stat = os.stat(embedding_file)
                signature = (stat.st_mtime_ns, stat.st_size)

            data.setflags(write=False)
            self._embedding_cache[user_id] = (signature, data)
            return data

    @staticmethod
    def _normalize(encoding):
        encoding = np.asarray(encoding, dtype=np.float32)
        norm = float(np.linalg.norm(encoding))
        return encoding / norm if norm > 0 else encoding

    @staticmethod
    def _validated_user_id(user_id):
        """Accept only positive integer identifiers before using them in file paths."""
        if isinstance(user_id, bool) or not re.fullmatch(r"[1-9][0-9]*", str(user_id)):
            raise ValueError("user_id harus berupa bilangan bulat positif.")
        return int(user_id)
