<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help & FAQ - TATU Voting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-vote-yea"></i>
                <span>TATU Voting System</span>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../index.php">Home</a>
                <a class="nav-link active" href="help.php">Help</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h2><i class="fas fa-question-circle"></i> Help & FAQ</h2>
                    </div>
                    <div class="card-body">
                        
                        <!-- Quick Start Guide -->
                        <div class="mb-5">
                            <h3 class="text-primary"><i class="fas fa-rocket"></i> Quick Start Guide</h3>
                            <div class="accordion" id="quickStartAccordion">
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#step1">
                                            Step 1: Connect Your Wallet
                                        </button>
                                    </h2>
                                    <div id="step1" class="accordion-collapse collapse show" data-bs-parent="#quickStartAccordion">
                                        <div class="accordion-body">
                                            <ol>
                                                <li>Click the "Connect Wallet" button in the top right</li>
                                                <li>Choose between MetaMask (desktop) or WalletConnect (mobile)</li>
                                                <li>Make sure your wallet address matches your registered address</li>
                                                <li>Approve the connection when prompted</li>
                                            </ol>
                                            <div class="alert alert-info">
                                                <i class="fas fa-info-circle"></i>
                                                <strong>Tip:</strong> If you're on mobile, use WalletConnect for better compatibility.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#step2">
                                            Step 2: Biometric Verification
                                        </button>
                                    </h2>
                                    <div id="step2" class="accordion-collapse collapse" data-bs-parent="#quickStartAccordion">
                                        <div class="accordion-body">
                                            <ol>
                                                <li>When you try to vote, you'll be prompted for biometric verification</li>
                                                <li>Use your fingerprint, face ID, or device lock pattern</li>
                                                <li>This ensures only you can cast your vote</li>
                                                <li>If biometric fails, you can use your device PIN/password</li>
                                            </ol>
                                            <div class="alert alert-warning">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                <strong>Security:</strong> This step is mandatory for all student voters.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#step3">
                                            Step 3: Cast Your Vote
                                        </button>
                                    </h2>
                                    <div id="step3" class="accordion-collapse collapse" data-bs-parent="#quickStartAccordion">
                                        <div class="accordion-body">
                                            <ol>
                                                <li>Browse through the available positions</li>
                                                <li>Click on a candidate to select them</li>
                                                <li>Review your selection carefully</li>
                                                <li>Click "Vote" to submit your choice</li>
                                                <li>Confirm the transaction in your wallet</li>
                                            </ol>
                                            <div class="alert alert-success">
                                                <i class="fas fa-check-circle"></i>
                                                <strong>Remember:</strong> You can vote for one candidate per position only.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Frequently Asked Questions -->
                        <div class="mb-5">
                            <h3 class="text-primary"><i class="fas fa-question"></i> Frequently Asked Questions</h3>
                            <div class="accordion" id="faqAccordion">
                                
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                            What wallets are supported?
                                        </button>
                                    </h2>
                                    <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body">
                                            <p>We support multiple wallet types:</p>
                                            <ul>
                                                <li><strong>MetaMask:</strong> Best for desktop/laptop users</li>
                                                <li><strong>WalletConnect:</strong> Perfect for mobile users with any wallet app</li>
                                                <li><strong>Other Web3 wallets:</strong> Any wallet that supports WalletConnect protocol</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                            Do I need cryptocurrency to vote?
                                        </button>
                                    </h2>
                                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body">
                                            <p><strong>No, you don't need cryptocurrency!</strong></p>
                                            <p>While we use blockchain technology for security, you don't need to spend any money. The system uses a test network that doesn't require real cryptocurrency.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                            Can I change my vote after submitting?
                                        </button>
                                    </h2>
                                    <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body">
                                            <p><strong>No, votes cannot be changed once submitted.</strong></p>
                                            <p>This is a security feature of blockchain technology. Once your vote is recorded, it becomes permanent and tamper-proof. Please review your choices carefully before submitting.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                            What if I don't have biometric authentication?
                                        </button>
                                    </h2>
                                    <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body">
                                            <p>If your device doesn't support biometric authentication:</p>
                                            <ul>
                                                <li>You can use your device PIN or password</li>
                                                <li>Or use a pattern lock if available</li>
                                                <li>Contact the admin if you're unable to authenticate</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                            How do I know my vote was recorded correctly?
                                        </button>
                                    </h2>
                                    <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body">
                                            <p>After voting, you'll receive:</p>
                                            <ul>
                                                <li>A success message confirming your vote</li>
                                                <li>A transaction hash that you can verify on the blockchain</li>
                                                <li>Your vote will be visible in the final results</li>
                                            </ul>
                                            <p><strong>Note:</strong> All votes are publicly verifiable on the blockchain for transparency.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq6">
                                            What happens if the election ends while I'm voting?
                                        </button>
                                    </h2>
                                    <div id="faq6" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                                        <div class="accordion-body">
                                            <p>If the election ends while you're in the voting process:</p>
                                            <ul>
                                                <li>You'll see a countdown timer showing remaining time</li>
                                                <li>Complete your vote before the timer reaches zero</li>
                                                <li>If the election ends, you won't be able to submit your vote</li>
                                                <li>Results will be automatically published after the election closes</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Troubleshooting -->
                        <div class="mb-5">
                            <h3 class="text-primary"><i class="fas fa-tools"></i> Troubleshooting</h3>
                            <div class="accordion" id="troubleshootingAccordion">
                                
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#trouble1">
                                            Wallet Connection Issues
                                        </button>
                                    </h2>
                                    <div id="trouble1" class="accordion-collapse collapse" data-bs-parent="#troubleshootingAccordion">
                                        <div class="accordion-body">
                                            <h5>Common Solutions:</h5>
                                            <ul>
                                                <li><strong>Wrong network:</strong> Make sure you're connected to the correct blockchain network</li>
                                                <li><strong>Wrong address:</strong> Ensure the connected wallet address matches your registered address</li>
                                                <li><strong>Browser issues:</strong> Try refreshing the page or using a different browser</li>
                                                <li><strong>Mobile issues:</strong> Use WalletConnect instead of MetaMask on mobile</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#trouble2">
                                            Biometric Authentication Problems
                                        </button>
                                    </h2>
                                    <div id="trouble2" class="accordion-collapse collapse" data-bs-parent="#troubleshootingAccordion">
                                        <div class="accordion-body">
                                            <h5>Solutions:</h5>
                                            <ul>
                                                <li><strong>Fingerprint not recognized:</strong> Try using a different finger or clean the sensor</li>
                                                <li><strong>Face ID issues:</strong> Ensure good lighting and remove face coverings</li>
                                                <li><strong>Device lock:</strong> Use your PIN or password as an alternative</li>
                                                <li><strong>Browser permissions:</strong> Allow biometric authentication when prompted</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#trouble3">
                                            Transaction Failures
                                        </button>
                                    </h2>
                                    <div id="trouble3" class="accordion-collapse collapse" data-bs-parent="#troubleshootingAccordion">
                                        <div class="accordion-body">
                                            <h5>What to do:</h5>
                                            <ul>
                                                <li><strong>Network congestion:</strong> Wait a few minutes and try again</li>
                                                <li><strong>Insufficient funds:</strong> This shouldn't happen on test network, but try refreshing</li>
                                                <li><strong>User rejected:</strong> Make sure you approve the transaction in your wallet</li>
                                                <li><strong>Already voted:</strong> Check if you've already voted for this position</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="alert alert-info">
                            <h4><i class="fas fa-envelope"></i> Need More Help?</h4>
                            <p>If you're still experiencing issues, please contact:</p>
                            <ul>
                                <li><strong>Technical Support:</strong> tech-support@tatu.edu.gh</li>
                                <li><strong>Student Affairs:</strong> student-affairs@tatu.edu.gh</li>
                                <li><strong>Emergency:</strong> +233 XX XXX XXXX</li>
                            </ul>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/ui-enhancements.js"></script>
</body>
</html>
