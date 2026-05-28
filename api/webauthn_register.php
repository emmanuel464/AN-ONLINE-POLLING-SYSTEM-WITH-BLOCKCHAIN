<?php
session_start();
require_once '../database/db_connect.php';
require_once '../vendor/autoload.php';

use Webauthn\Server;
use Webauthn\PublicKeyCredentialSource;
use Webauthn\PublicKeyCredentialUserEntity;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\PublicKeyCredentialCreationOptions;

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $data['user_id'] ?? null;
$user_name = $data['user_name'] ?? null;
$user_display_name = $data['user_display_name'] ?? null;

if (!$user_id || !$user_name) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get user details
    $stmt = $conn->prepare("SELECT name, email, matricNo FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit();
    }
    
    // Create WebAuthn server
    $rpEntity = new PublicKeyCredentialRpEntity(
        'TTU Student Elections', // Relying Party Name
        'localhost' // Relying Party ID (your domain in production)
    );
    
    $userEntity = new PublicKeyCredentialUserEntity(
        $user_name,
        $user_id,
        $user_display_name ?: $user['name']
    );
    
    $server = new Server($rpEntity);
    
    // Generate challenge
    $challenge = random_bytes(32);
    
    // Create registration options
    $publicKeyCredentialParameters = [
        new PublicKeyCredentialParameters('public-key', -7), // ES256
        new PublicKeyCredentialParameters('public-key', -257), // RS256
    ];
    
    $authenticatorSelectionCriteria = new AuthenticatorSelectionCriteria();
    $authenticatorSelectionCriteria->setUserVerification(AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED);
    $authenticatorSelectionCriteria->setAuthenticatorAttachment(AuthenticatorSelectionCriteria::AUTHENTICATOR_ATTACHMENT_PLATFORM);
    
    $publicKeyCredentialCreationOptions = $server->generatePublicKeyCredentialCreationOptions(
        $userEntity,
        $publicKeyCredentialParameters,
        $challenge,
        $authenticatorSelectionCriteria
    );
    
    // Store challenge in database
    $stmt = $conn->prepare("INSERT INTO webauthn_challenges (user_id, challenge, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE))");
    $stmt->execute([$user_id, base64_encode($challenge)]);
    
    echo json_encode([
        'success' => true,
        'data' => $publicKeyCredentialCreationOptions->jsonSerialize()
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
