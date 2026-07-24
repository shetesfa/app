<?php
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$room_id = $_GET['room'] ?? 'room_' . uniqid();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Video Call - EduLink Ethiopia</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #1a1a2e; }
        .container { display: flex; flex-direction: column; height: 100vh; }
        .video-grid { flex: 1; display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 10px; padding: 20px; background: #0f0f1a; }
        .video-container { position: relative; background: #000; border-radius: 12px; overflow: hidden; }
        video { width: 100%; height: 100%; object-fit: cover; }
        .controls { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); display: flex; gap: 20px; background: rgba(0,0,0,0.8); padding: 15px 25px; border-radius: 50px; backdrop-filter: blur(10px); z-index: 100; }
        .control-btn { width: 50px; height: 50px; border-radius: 50%; border: none; cursor: pointer; font-size: 20px; transition: transform 0.2s; }
        .control-btn:hover { transform: scale(1.1); }
        .mic { background: #4caf50; color: white; }
        .cam { background: #2196f3; color: white; }
        .end { background: #f44336; color: white; }
        .room-info { position: fixed; top: 20px; left: 20px; background: rgba(0,0,0,0.6); color: white; padding: 8px 16px; border-radius: 20px; font-size: 12px; z-index: 100; }
        .share-btn { background: #ff9800; color: white; }
        @media (max-width: 768px) { .video-grid { grid-template-columns: 1fr; } .control-btn { width: 40px; height: 40px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="room-info">
            Room: <?php echo $room_id; ?>
            <button onclick="copyRoomId()" style="margin-left:10px; background:rgba(255,255,255,0.3); border:none; color:white; padding:2px 8px; border-radius:5px;">Copy</button>
        </div>
        
        <div class="video-grid" id="videoGrid">
            <div class="video-container" id="localVideo">
                <video id="localVideoElement" autoplay muted playsinline></video>
                <div style="position:absolute; bottom:10px; left:10px; color:white; background:rgba(0,0,0,0.5); padding:2px 8px; border-radius:5px;">You</div>
            </div>
        </div>
        
        <div class="controls">
            <button class="control-btn mic" id="micBtn" onclick="toggleMic()">🎤</button>
            <button class="control-btn cam" id="camBtn" onclick="toggleCam()">📹</button>
            <button class="control-btn share-btn" onclick="shareScreen()">🖥️</button>
            <button class="control-btn end" onclick="endCall()">📞</button>
        </div>
    </div>
    
    <script>
        let localStream = null;
        let peerConnection = null;
        let roomId = '<?php echo $room_id; ?>';
        let userId = 'user_' + Math.random().toString(36).substr(2, 9);
        
        const configuration = {
            iceServers: [
                { urls: 'stun:stun.l.google.com:19302' },
                { urls: 'stun:stun1.l.google.com:19302' }
            ]
        };
        
        // Initialize WebRTC
        async function init() {
            try {
                localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
                document.getElementById('localVideoElement').srcObject = localStream;
                
                // Connect to signaling server (simplified - using localStorage for demo)
                // In production, use WebSocket or Firebase
                
                setupPeerConnection();
                createOffer();
            } catch (error) {
                console.error('Error accessing media devices:', error);
                alert('Could not access camera/microphone');
            }
        }
        
        function setupPeerConnection() {
            peerConnection = new RTCPeerConnection(configuration);
            
            localStream.getTracks().forEach(track => {
                peerConnection.addTrack(track, localStream);
            });
            
            peerConnection.ontrack = (event) => {
                const remoteVideo = document.createElement('video');
                remoteVideo.autoplay = true;
                remoteVideo.playsInline = true;
                remoteVideo.srcObject = event.streams[0];
                
                const container = document.createElement('div');
                container.className = 'video-container';
                container.appendChild(remoteVideo);
                document.getElementById('videoGrid').appendChild(container);
            };
            
            peerConnection.onicecandidate = (event) => {
                if (event.candidate) {
                    // Send candidate to other peer
                    console.log('ICE candidate:', event.candidate);
                }
            };
        }
        
        async function createOffer() {
            const offer = await peerConnection.createOffer();
            await peerConnection.setLocalDescription(offer);
            // Send offer to other peer
        }
        
        function toggleMic() {
            if (localStream) {
                const audioTrack = localStream.getAudioTracks()[0];
                audioTrack.enabled = !audioTrack.enabled;
                document.getElementById('micBtn').style.opacity = audioTrack.enabled ? '1' : '0.5';
            }
        }
        
        function toggleCam() {
            if (localStream) {
                const videoTrack = localStream.getVideoTracks()[0];
                videoTrack.enabled = !videoTrack.enabled;
                document.getElementById('camBtn').style.opacity = videoTrack.enabled ? '1' : '0.5';
            }
        }
        
        async function shareScreen() {
            try {
                const screenStream = await navigator.mediaDevices.getDisplayMedia({ video: true });
                const videoTrack = screenStream.getVideoTracks()[0];
                const sender = peerConnection.getSenders().find(s => s.track.kind === 'video');
                sender.replaceTrack(videoTrack);
                
                videoTrack.onended = () => {
                    const originalVideoTrack = localStream.getVideoTracks()[0];
                    sender.replaceTrack(originalVideoTrack);
                };
            } catch (error) {
                console.error('Screen sharing failed:', error);
            }
        }
        
        function endCall() {
            if (localStream) {
                localStream.getTracks().forEach(track => track.stop());
            }
            if (peerConnection) {
                peerConnection.close();
            }
            window.location.href = '../dashboard.php';
        }
        
        function copyRoomId() {
            navigator.clipboard.writeText(roomId);
            alert('Room ID copied! Share it with others to join the call.');
        }
        
        // Start call
        init();
        
        // Handle page unload
        window.addEventListener('beforeunload', () => {
            if (localStream) {
                localStream.getTracks().forEach(track => track.stop());
            }
        });
    </script>
</body>
</html>