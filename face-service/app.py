import os
from flask import Flask, request, jsonify
from services.face_service import PythonFaceService

app = Flask(__name__)
app.config['MAX_CONTENT_LENGTH'] = 8 * 1024 * 1024

# Initialize Face Service with root directory
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
face_service = PythonFaceService(BASE_DIR)

@app.route('/health', methods=['GET'])
def health_check():
    return jsonify({
        "status": "online",
        "service": "SIFARA Python Face Recognition REST API",
        "version": "1.0.0"
    }), 200

@app.route('/register', methods=['POST'])
def register():
    data = request.get_json(silent=True)
    if not data or 'user_id' not in data or 'images' not in data:
        return jsonify({
            "success": False,
            "message": "Payload request tidak valid. Diperlukan user_id dan array images."
        }), 400

    user_id = data['user_id']
    images = data['images']

    if not isinstance(images, list) or not 1 <= len(images) <= 3:
        return jsonify({
            "success": False,
            "message": "Harus mengirim 1 sampai 3 foto wajah."
        }), 400

    try:
        result = face_service.register_user(user_id, images)
    except (ValueError, TypeError) as e:
        return jsonify({"success": False, "message": str(e)}), 400
    status_code = 200 if result.get('success') else 400
    return jsonify(result), status_code

@app.route('/verify', methods=['POST'])
def verify():
    data = request.get_json(silent=True)
    if not data or 'user_id' not in data or 'images' not in data:
        return jsonify({
            "success": False,
            "match": False,
            "distance": None,
            "confidence": 0.0,
            "message": "Payload request tidak valid. Diperlukan user_id dan images."
        }), 400

    user_id = data['user_id']
    images = data['images']

    try:
        result = face_service.verify_user(user_id, images)
    except (ValueError, TypeError) as e:
        return jsonify({
            "success": False,
            "match": False,
            "distance": None,
            "confidence": 0.0,
            "message": str(e),
        }), 400
    return jsonify(result), 200

@app.route('/reset', methods=['POST'])
def reset_registration():
    data = request.get_json(silent=True)
    if not data or 'user_id' not in data:
        return jsonify({"success": False, "message": "Payload request memerlukan user_id."}), 400

    try:
        result = face_service.reset_user(data['user_id'])
    except (ValueError, TypeError) as e:
        return jsonify({"success": False, "message": str(e)}), 400
    except OSError as e:
        app.logger.exception("Gagal menghapus data wajah")
        return jsonify({"success": False, "message": "Gagal menghapus berkas wajah."}), 500
    return jsonify(result), 200

if __name__ == '__main__':
    print("==================================================")
    print(" SIFARA Python Face Recognition Service Started   ")
    print(" Running on http://127.0.0.1:5000                 ")
    print("==================================================")
    # Laravel calls this service on localhost; do not expose registration/reset
    # endpoints to every device on the network by default.
    app.run(host='127.0.0.1', port=5000, debug=False)
