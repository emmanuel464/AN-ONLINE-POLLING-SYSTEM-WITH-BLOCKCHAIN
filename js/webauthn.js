// WebAuthn (Passkey) Handler for Voting Verification

class WebAuthnHandler {
    constructor() {
        this.isSupported = window.PublicKeyCredential && 
                          PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable &&
                          PublicKeyCredential.isConditionalMediationAvailable;
    }

    // Check if WebAuthn is supported
    async checkSupport() {
        if (!this.isSupported) {
            console.warn('WebAuthn not supported');
            return false;
        }

        try {
            const available = await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
            const conditional = await PublicKeyCredential.isConditionalMediationAvailable();
            return available && conditional;
        } catch (error) {
            console.error('WebAuthn support check failed:', error);
            return false;
        }
    }

    // Register passkey for a user
    async registerPasskey(userId, userName, userDisplayName) {
        try {
            // Get registration options from server
            const response = await fetch('api/webauthn_register.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    user_id: userId,
                    user_name: userName,
                    user_display_name: userDisplayName
                })
            });

            const options = await response.json();
            if (!options.success) {
                throw new Error(options.message || 'Failed to get registration options');
            }

            // Create credentials
            const credential = await SimpleWebAuthnBrowser.startRegistration(options.data);

            // Verify with server
            const verificationResponse = await fetch('api/webauthn_verify.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    user_id: userId,
                    credential: credential
                })
            });

            const verification = await verificationResponse.json();
            if (!verification.success) {
                throw new Error(verification.message || 'Passkey registration failed');
            }

            return true;
        } catch (error) {
            console.error('Passkey registration failed:', error);
            throw error;
        }
    }

    // Verify passkey before voting
    async verifyPasskey(userId) {
        try {
            // Get authentication options from server
            const response = await fetch('api/webauthn_authenticate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            });

            const options = await response.json();
            if (!options.success) {
                throw new Error(options.message || 'Failed to get authentication options');
            }

            // Authenticate with passkey
            const credential = await SimpleWebAuthnBrowser.startAuthentication(options.data);

            // Verify with server
            const verificationResponse = await fetch('api/webauthn_verify_auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    user_id: userId,
                    credential: credential
                })
            });

            const verification = await verificationResponse.json();
            if (!verification.success) {
                throw new Error(verification.message || 'Passkey verification failed');
            }

            return true;
        } catch (error) {
            console.error('Passkey verification failed:', error);
            throw error;
        }
    }

    // Show passkey setup modal
    showSetupModal(userId, userName, userDisplayName) {
        const modalHtml = `
            <div class="modal fade" id="passkeySetupModal" tabindex="-1" aria-labelledby="passkeySetupModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="passkeySetupModalLabel">Setup Passkey for Secure Voting</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="text-center mb-3">
                                <i class="fas fa-fingerprint fa-3x text-primary"></i>
                            </div>
                            <p>To ensure secure voting, please setup a passkey using your device's biometric authentication (fingerprint, face ID) or device password.</p>
                            <div class="alert alert-info">
                                <strong>Supported:</strong> Fingerprint, Face ID, Device Password, PIN
                            </div>
                            <div id="passkeySetupStatus" class="alert alert-warning" style="display:none;">
                                Setting up passkey...
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Skip for Now</button>
                            <button type="button" class="btn btn-primary" onclick="setupPasskey(${userId}, '${userName}', '${userDisplayName}')">
                                <i class="fas fa-fingerprint"></i> Setup Passkey
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Remove existing modal if any
        const existingModal = document.getElementById('passkeySetupModal');
        if (existingModal) {
            existingModal.remove();
        }

        // Add modal to page
        document.body.insertAdjacentHTML('beforeend', modalHtml);

        // Show modal
        const modal = new bootstrap.Modal(document.getElementById('passkeySetupModal'));
        modal.show();
    }

    // Show passkey verification modal
    showVerificationModal(userId, onSuccess, onError) {
        const modalHtml = `
            <div class="modal fade" id="passkeyVerifyModal" tabindex="-1" aria-labelledby="passkeyVerifyModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="passkeyVerifyModalLabel">Verify Your Identity</h5>
                        </div>
                        <div class="modal-body">
                            <div class="text-center mb-3">
                                <i class="fas fa-shield-alt fa-3x text-warning"></i>
                            </div>
                            <p>Please verify your identity using your device's biometric authentication or password to proceed with voting.</p>
                            <div id="passkeyVerifyStatus" class="alert alert-info">
                                Waiting for verification...
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" onclick="cancelPasskeyVerification()">Cancel</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Remove existing modal if any
        const existingModal = document.getElementById('passkeyVerifyModal');
        if (existingModal) {
            existingModal.remove();
        }

        // Add modal to page
        document.body.insertAdjacentHTML('beforeend', modalHtml);

        // Show modal
        const modal = new bootstrap.Modal(document.getElementById('passkeyVerifyModal'));
        modal.show();

        // Start verification
        this.verifyPasskey(userId)
            .then(() => {
                modal.hide();
                if (onSuccess) onSuccess();
            })
            .catch((error) => {
                const statusDiv = document.getElementById('passkeyVerifyStatus');
                if (statusDiv) {
                    statusDiv.className = 'alert alert-danger';
                    statusDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${error.message}`;
                }
                if (onError) onError(error);
            });
    }
}

// Global WebAuthn handler
const webauthnHandler = new WebAuthnHandler();

// Setup passkey function (called from modal)
async function setupPasskey(userId, userName, userDisplayName) {
    const statusDiv = document.getElementById('passkeySetupStatus');
    if (statusDiv) {
        statusDiv.style.display = 'block';
        statusDiv.className = 'alert alert-info';
        statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Setting up passkey...';
    }

    try {
        await webauthnHandler.registerPasskey(userId, userName, userDisplayName);
        
        if (statusDiv) {
            statusDiv.className = 'alert alert-success';
            statusDiv.innerHTML = '<i class="fas fa-check"></i> Passkey setup successful!';
        }

        // Close modal after 2 seconds
        setTimeout(() => {
            const modal = bootstrap.Modal.getInstance(document.getElementById('passkeySetupModal'));
            modal.hide();
        }, 2000);

    } catch (error) {
        if (statusDiv) {
            statusDiv.className = 'alert alert-danger';
            statusDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${error.message}`;
        }
    }
}

// Cancel passkey verification
function cancelPasskeyVerification() {
    const modal = bootstrap.Modal.getInstance(document.getElementById('passkeyVerifyModal'));
    modal.hide();
}

// Enhanced vote function with passkey verification
async function voteWithPasskey(candidateId, userId) {
    try {
        // First verify passkey
        await new Promise((resolve, reject) => {
            webauthnHandler.showVerificationModal(userId, resolve, reject);
        });

        // If passkey verification successful, proceed with voting
        await performVote(candidateId);
    } catch (error) {
        console.error('Voting failed:', error);
        alert('Voting cancelled or failed: ' + error.message);
    }
}
