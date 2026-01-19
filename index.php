<?php 
// 🔐 Protected Page - Login required
require_once 'auth_check.php';
include 'db_connect.php'; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Fees Management - Add Member</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏋️ Gym Fees Management</h1>
            <p>Manage your gym members efficiently</p>
        </div>
        
        <div class="content">
            <div class="form-container">
                <h2><span class="gym-icon">👤</span>Add New Member</h2>
                <form method="POST" action="save_member.php">
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="Enter member's full name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Pakistani Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-control" placeholder="03XX-XXXXXXX" maxlength="12" required>
                    </div>
                    
                    <!-- Gender Selection -->
                    <div class="form-group">
                        <label>Gender</label>
                        <div class="gender-selection">
                            <label class="gender-option">
                                <input type="radio" name="gender" value="Male" checked>
                                <span class="gender-label">👨 Male</span>
                            </label>
                            <label class="gender-option">
                                <input type="radio" name="gender" value="Female">
                                <span class="gender-label">👩 Female</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="fee">Monthly Fee (Rs)</label>
                        <input type="number" id="fee" name="fee" class="form-control" placeholder="Enter monthly fee amount in Rs" min="0" step="0.01" required>
                    </div>
                    
                    <!-- Custom Registration Date (Optional) -->
                    <div class="form-group">
                        <label for="registration_date">Registration Date (Optional)</label>
                        <input type="date" id="registration_date" name="registration_date" class="form-control" max="<?= date('Y-m-d') ?>">
                        <small class="form-text">
                            💡 Leave empty for today's date. Use this to add old members with their actual registration date.
                        </small>
                    </div>
                    
                    <!-- Photo Capture Section -->
                    <div class="form-group">
                        <label>Member Photo (Optional)</label>
                        <div class="photo-capture-container">
                            <!-- Photo Preview -->
                            <div id="photoPreview" class="photo-preview" style="display: none;">
                                <img id="capturedPhoto" src="" alt="Captured Photo">
                                <button type="button" class="btn-icon btn-remove" onclick="removePhoto()" title="Remove Photo">🗑️</button>
                            </div>
                            
                            <!-- Camera Interface -->
                            <div id="cameraInterface" style="display: none;">
                                <video id="video" autoplay playsinline></video>
                                <canvas id="canvas" style="display: none;"></canvas>
                                <div class="camera-controls">
                                    <button type="button" class="btn btn-secondary" onclick="capturePhoto()">
                                        📸 Capture Photo
                                    </button>
                                    <button type="button" class="btn btn-info" onclick="switchCamera()" id="switchBtn" title="Switch Camera">
                                        🔄 Switch Camera
                                    </button>
                                    <button type="button" class="btn btn-ghost" onclick="stopCamera()">
                                        ❌ Cancel
                                    </button>
                                </div>
                                <div class="camera-indicator" id="cameraIndicator">
                                    📱 Front Camera
                                </div>
                            </div>
                            
                            <!-- Camera Button (Initial State) -->
                            <button type="button" id="cameraBtn" class="btn btn-camera" onclick="startCamera()">
                                📷 Take Photo with Camera
                            </button>
                        </div>
                        <small class="form-text">Click to take a photo with your device camera</small>
                        
                        <!-- Hidden input to store Base64 photo data -->
                        <input type="hidden" id="photoData" name="photo" value="">
                    </div>
                    
                    <button type="submit" class="btn btn-success" id="submitBtn">
                        <span class="gym-icon">💾</span>Save Member
                    </button>
                </form>
            </div>
            
            <div class="nav-links">
                <a href="view_member.php" class="btn">
                    <span class="gym-icon">👥</span>View All Members
                </a>
            </div>
        </div>
    </div>

    <script>
    // ============================================
    // PREVENT DOUBLE FORM SUBMISSION
    // ============================================
    const form = document.querySelector('form');
    const submitBtn = document.getElementById('submitBtn');
    let isSubmitting = false;
    
    form.addEventListener('submit', function(e) {
        // Prevent double submission
        if (isSubmitting) {
            e.preventDefault();
            return false;
        }
        
        // Mark as submitting
        isSubmitting = true;
        
        // Disable button and show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="gym-icon">⏳</span>Saving...';
        submitBtn.style.opacity = '0.6';
        submitBtn.style.cursor = 'not-allowed';
    });
    
    // Auto-add dash in phone number after 4 digits
    document.getElementById('phone').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, ''); // Remove non-digits
        
        if (value.length >= 4) {
            value = value.substring(0, 4) + '-' + value.substring(4, 11);
        }
        
        e.target.value = value;
    });
    
    // ============================================
    // WEBCAM PHOTO CAPTURE FUNCTIONALITY
    // ============================================
    
    let stream = null;
    let currentFacingMode = 'user'; // 'user' = front camera, 'environment' = back camera
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const photoData = document.getElementById('photoData');
    const cameraInterface = document.getElementById('cameraInterface');
    const cameraBtn = document.getElementById('cameraBtn');
    const photoPreview = document.getElementById('photoPreview');
    const capturedPhoto = document.getElementById('capturedPhoto');
    
    // Start Camera
    async function startCamera() {
        try {
            // Request camera permission
            stream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: currentFacingMode // Use current facing mode
                } 
            });
            
            video.srcObject = stream;
            
            // Show camera interface, hide button
            cameraInterface.style.display = 'block';
            cameraBtn.style.display = 'none';
            photoPreview.style.display = 'none';
            
            // Update camera indicator
            updateCameraIndicator();
            
        } catch (err) {
            console.error('Camera error:', err);
            alert('❌ Cannot access camera. Please check permissions.\n\nError: ' + err.message);
        }
    }
    
    // Switch between front and back camera
    async function switchCamera() {
        // Stop current stream
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
        }
        
        // Toggle facing mode
        currentFacingMode = (currentFacingMode === 'user') ? 'environment' : 'user';
        
        // Restart camera with new facing mode
        try {
            stream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: currentFacingMode
                } 
            });
            
            video.srcObject = stream;
            
            // Update indicator
            updateCameraIndicator();
            
        } catch (err) {
            console.error('Switch camera error:', err);
            alert('❌ Cannot switch camera.\n\nError: ' + err.message);
            // Revert to previous facing mode if failed
            currentFacingMode = (currentFacingMode === 'user') ? 'environment' : 'user';
        }
    }
    
    // Update camera indicator text
    function updateCameraIndicator() {
        const indicator = document.getElementById('cameraIndicator');
        if (currentFacingMode === 'user') {
            indicator.textContent = '📱 Front Camera';
            indicator.style.background = 'rgba(16, 172, 132, 0.2)';
        } else {
            indicator.textContent = '📷 Back Camera';
            indicator.style.background = 'rgba(108, 92, 231, 0.2)';
        }
    }
    
    // Capture Photo
    function capturePhoto() {
        // Set canvas dimensions to match video
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        
        // Draw video frame to canvas
        const context = canvas.getContext('2d');
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        
        // Convert to Base64 (JPEG format, 80% quality for smaller size)
        const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
        
        // Resize image to max 300x300 for storage efficiency
        resizeImage(dataUrl, 300, 300, (resizedDataUrl) => {
            // Store in hidden input
            photoData.value = resizedDataUrl;
            
            // Show preview
            capturedPhoto.src = resizedDataUrl;
            photoPreview.style.display = 'block';
            
            // Stop camera and hide interface
            stopCamera();
            
            console.log('Photo captured! Size:', Math.round(resizedDataUrl.length / 1024), 'KB');
        });
    }
    
    // Resize image to reduce file size
    function resizeImage(dataUrl, maxWidth, maxHeight, callback) {
        const img = new Image();
        img.onload = function() {
            let width = img.width;
            let height = img.height;
            
            // Calculate new dimensions (maintain aspect ratio)
            if (width > height) {
                if (width > maxWidth) {
                    height = Math.round(height * maxWidth / width);
                    width = maxWidth;
                }
            } else {
                if (height > maxHeight) {
                    width = Math.round(width * maxHeight / height);
                    height = maxHeight;
                }
            }
            
            // Create resized canvas
            const resizeCanvas = document.createElement('canvas');
            resizeCanvas.width = width;
            resizeCanvas.height = height;
            
            const ctx = resizeCanvas.getContext('2d');
            ctx.drawImage(img, 0, 0, width, height);
            
            // Return resized Base64
            callback(resizeCanvas.toDataURL('image/jpeg', 0.8));
        };
        img.src = dataUrl;
    }
    
    // Stop Camera
    function stopCamera() {
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }
        
        cameraInterface.style.display = 'none';
        cameraBtn.style.display = 'block';
    }
    
    // Remove Photo
    function removePhoto() {
        photoData.value = '';
        photoPreview.style.display = 'none';
        cameraBtn.style.display = 'block';
        capturedPhoto.src = '';
    }
    
    // Clean up camera on page unload
    window.addEventListener('beforeunload', () => {
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
        }
    });
    </script>
    
    <style>
    /* Gender Selection Styles */
    .gender-selection {
        display: flex;
        gap: 15px;
        margin-top: 8px;
    }
    
    .gender-option {
        flex: 1;
        position: relative;
        cursor: pointer;
    }
    
    .gender-option input[type="radio"] {
        position: absolute;
        opacity: 0;
        cursor: pointer;
    }
    
    .gender-label {
        display: block;
        padding: 12px 20px;
        background: rgba(255, 255, 255, 0.05);
        border: 2px solid rgba(255, 255, 255, 0.2);
        border-radius: 10px;
        text-align: center;
        font-size: 1rem;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .gender-option input[type="radio"]:checked + .gender-label {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-color: #667eea;
        color: white;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        transform: translateY(-2px);
    }
    
    .gender-label:hover {
        border-color: #667eea;
        transform: translateY(-1px);
    }
    
    /* Photo Capture Styles */
    .photo-capture-container {
        margin-top: 10px;
        text-align: center;
    }
    
    .btn-camera {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 12px 24px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 1rem;
        transition: all 0.3s ease;
        display: inline-block;
        width: 100%;
    }
    
    .btn-camera:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
    
    #cameraInterface {
        margin-top: 15px;
        background: rgba(30, 30, 30, 0.95);
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
    }
    
    #video {
        width: 100%;
        max-width: 500px;
        height: auto;
        border-radius: 8px;
        border: 3px solid rgba(102, 126, 234, 0.5);
        display: block;
        margin: 0 auto;
    }
    
    .camera-controls {
        margin-top: 15px;
        display: flex;
        gap: 10px;
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .camera-indicator {
        margin-top: 10px;
        padding: 8px 15px;
        background: rgba(16, 172, 132, 0.2);
        border: 1px solid rgba(16, 172, 132, 0.4);
        border-radius: 20px;
        color: #fff;
        font-size: 0.9rem;
        font-weight: 500;
        text-align: center;
        transition: all 0.3s ease;
    }
    
    .btn-info {
        background: linear-gradient(135deg, rgba(108, 92, 231, 0.95), rgba(0, 150, 255, 0.95));
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-info:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(108, 92, 231, 0.4);
    }
    
    .photo-preview {
        position: relative;
        display: inline-block;
        margin-top: 15px;
    }
    
    .photo-preview img {
        width: 200px;
        height: 200px;
        object-fit: cover;
        border-radius: 50%;
        border: 4px solid #667eea;
        box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
    }
    
    .btn-icon {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        padding: 5px;
        transition: transform 0.2s;
    }
    
    .btn-icon:hover {
        transform: scale(1.2);
    }
    
    .btn-remove {
        position: absolute;
        top: -10px;
        right: -10px;
        background: #ff4757;
        border-radius: 50%;
        width: 35px;
        height: 35px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 10px rgba(255, 71, 87, 0.4);
    }
    
    .form-text {
        color: rgba(255, 255, 255, 0.6);
        font-size: 0.85rem;
        margin-top: 8px;
        display: block;
    }
    
    @media (max-width: 768px) {
        #video {
            max-width: 100%;
        }
        
        .photo-preview img {
            width: 150px;
            height: 150px;
        }
    }
    </style>
</body>
</html>
