import 'package:material_ui/material_ui.dart';
import 'package:image_picker/image_picker.dart';

/// Membuka kamera perangkat untuk memotret bukti absensi.
///
/// Foto absensi wajib diambil langsung dari kamera (bukan galeri) agar
/// sesuai aturan validasi `App\Rules\AttendancePhoto` di sisi Laravel.
class CameraService {
  CameraService({ImagePicker? picker}) : _picker = picker ?? ImagePicker();

  final ImagePicker _picker;

  Future<String?> capture({
    required String title,
    CameraDevice preferredCameraDevice = CameraDevice.front,
  }) async {
    try {
      final shot = await _picker.pickImage(
        source: ImageSource.camera,
        preferredCameraDevice: preferredCameraDevice,
        imageQuality: 70,
        maxWidth: 1600,
        maxHeight: 1600,
      );

      return shot?.path;
    } catch (error) {
      throw CameraException(
        'Kamera tidak dapat dibuka. Pastikan izin kamera sudah diberikan.',
        detail: '$error',
      );
    }
  }
}

class CameraException implements Exception {
  CameraException(this.message, {this.detail});

  final String message;
  final String? detail;

  @override
  String toString() => message;
}

/// Dialog bantuan singkat sebelum membuka kamera.
Future<bool> confirmCamera(BuildContext context, {required String message}) async {
  final result = await showDialog<bool>(
    context: context,
    builder: (context) => AlertDialog(
      title: const Text('Ambil Foto'),
      content: Text(message),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(false),
          child: const Text('Batal'),
        ),
        FilledButton.icon(
          onPressed: () => Navigator.of(context).pop(true),
          icon: const Icon(Icons.photo_camera_outlined),
          label: const Text('Buka Kamera'),
        ),
      ],
    ),
  );

  return result ?? false;
}
