// Web3 and contract configuration
let web3;
let contract;
let userAccount;
let isWeb3Initialized = false;
let currentProvider = null;

// Global variables for position navigation
let currentPositionIndex = 0;
let allPositions = [];

// Legacy helper retained for backward compatibility (now a no-op)
async function refreshBlockchainCandidateIndex() {
    return;
}

function getAppBasePath() {
    try {
        const pathSegments = window.location.pathname.split('/').filter(Boolean);
        const stopSegments = ['admin', 'pages', 'api'];
        const stopIndex = pathSegments.findIndex(segment => stopSegments.includes(segment));
        const baseSegments = stopIndex === -1 ? pathSegments : pathSegments.slice(0, stopIndex);
        return baseSegments.length ? `/${baseSegments.join('/')}` : '';
    } catch (err) {
        console.warn('Failed to compute base path, defaulting to empty string:', err);
        return '';
    }
}

// WalletConnect configuration
const walletConnectConfig = {
    rpc: {
        11155111: "https://sepolia.infura.io/v3/YOUR_INFURA_PROJECT_ID", // Sepolia
        1337: "http://127.0.0.1:7545" // Ganache
    },
    chainId: 1337, // Default to Ganache, change to 11155111 for Sepolia
    qrcode: true
};

// Initialize Web3 and contract with multi-wallet support
async function initWeb3() {
    if (isWeb3Initialized) {
        console.log('Web3 already initialized, skipping...');
        return;
    }
    
    console.log('Initializing Web3...');
    
    // Try MetaMask first
    if (typeof window.ethereum !== 'undefined') {
        try {
            await window.ethereum.request({ method: 'eth_requestAccounts' });
            web3 = new Web3(window.ethereum);
            currentProvider = 'metamask';
            await setupWeb3();
            return;
        } catch (error) {
            console.log('MetaMask connection failed, trying WalletConnect...');
        }
    }
    
    // Fallback to WalletConnect
    await initWalletConnect();
}

// Initialize WalletConnect
async function initWalletConnect() {
    try {
        const provider = new WalletConnectProvider.default(walletConnectConfig);
        await provider.enable();
        web3 = new Web3(provider);
        currentProvider = 'walletconnect';
        await setupWeb3();
    } catch (error) {
        console.error('WalletConnect initialization failed:', error);
        updateWalletStatus(false, 'Please connect a wallet to continue');
    }
}

// Setup Web3 after provider is connected
async function setupWeb3() {
    try {
        // Get user account
        const accounts = await web3.eth.getAccounts();
        userAccount = accounts[0];
        console.log('User account:', userAccount);
        
        // Check network
        const networkId = await web3.eth.net.getId();
        console.log('Connected to network ID:', networkId);
        
        // Validate network compatibility
        const expectedNetworks = [11155111, 1337, 5777]; // Sepolia, Ganache variants
        if (!expectedNetworks.includes(networkId)) {
            console.warn('⚠️ Unexpected network ID:', networkId);
            updateWalletStatus(false, `Wrong network. Please switch to Sepolia or Ganache.`);
            return;
        }
        
        // Check if we can communicate with the network
        try {
            const latestBlock = await web3.eth.getBlockNumber();
            console.log('Latest block number:', latestBlock);
        } catch (blockErr) {
            console.error('❌ Cannot communicate with network:', blockErr);
            updateWalletStatus(false, 'Network connection failed. Please check your RPC endpoint.');
            return;
        }
        
        // Initialize contract
        console.log('Initializing contract with address:', contractConfig.contractAddress);
        contract = new web3.eth.Contract(
            contractConfig.contractABI,
            contractConfig.contractAddress
        );
        
        // Make variables globally accessible
        window.contract = contract;
        window.userAccount = userAccount;
        window.web3 = web3;
        
        // Test contract connection
        await testContractConnection();

        // Update UI
        updateWalletStatus(true, `Connected: ${userAccount.substring(0, 6)}...${userAccount.substring(38)}`);
        loadCandidates();
        
        // Mark as initialized
        isWeb3Initialized = true;
        console.log('Web3 initialization completed successfully');
        
        // Listen for account changes (MetaMask only)
        if (currentProvider === 'metamask' && window.ethereum) {
            window.ethereum.on('accountsChanged', function (accounts) {
                userAccount = accounts[0];
                window.userAccount = userAccount;
                updateWalletStatus(true, `Connected: ${userAccount.substring(0, 6)}...${userAccount.substring(38)}`);
            });
        }
        
    } catch (error) {
        console.error('Web3 setup error:', error);
        updateWalletStatus(false, 'Connection failed. Please try again.');
    }
}

// Open wallet connection modal
async function openWalletModal() {
    const modalHtml = `
        <div class="modal fade" id="walletModal" tabindex="-1" aria-labelledby="walletModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="walletModalLabel">Connect Your Wallet</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-12 mb-3">
                                <button class="btn btn-outline-primary w-100" onclick="connectMetaMask()">
                                    <i class="fab fa-ethereum"></i> MetaMask (Desktop)
                                </button>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-outline-success w-100" onclick="connectWalletConnect()">
                                    <i class="fas fa-mobile-alt"></i> WalletConnect (Mobile/Any Wallet)
                                </button>
                            </div>
                        </div>
                        <div class="mt-3">
                            <small class="text-muted">
                                <strong>Desktop users:</strong> Use MetaMask for faster connection<br>
                                <strong>Mobile users:</strong> Use WalletConnect to connect any wallet app
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal if any
    const existingModal = document.getElementById('walletModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('walletModal'));
    modal.show();
}

// Connect MetaMask
async function connectMetaMask() {
    try {
        if (typeof window.ethereum === 'undefined') {
            alert('MetaMask is not installed. Please install MetaMask or use WalletConnect.');
            return;
        }
        
        await window.ethereum.request({ method: 'eth_requestAccounts' });
        web3 = new Web3(window.ethereum);
        currentProvider = 'metamask';
        
        // Close modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('walletModal'));
        modal.hide();
        
        await setupWeb3();
    } catch (error) {
        console.error('MetaMask connection failed:', error);
        alert('Failed to connect MetaMask. Please try again.');
    }
}

// Connect WalletConnect
async function connectWalletConnect() {
    try {
        await initWalletConnect();
        
        // Close modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('walletModal'));
        modal.hide();
    } catch (error) {
        console.error('WalletConnect connection failed:', error);
        alert('Failed to connect WalletConnect. Please try again.');
    }
}

// Update wallet status display
function updateWalletStatus(connected, message) {
    const statusDiv = document.getElementById('wallet-status');
    const statusText = document.getElementById('wallet-status-text');
    const connectBtn = document.getElementById('connect-wallet-btn');
    
    if (statusDiv) {
        statusDiv.className = `metamask-status ${connected ? 'connected' : 'disconnected'}`;
        if (statusText) statusText.textContent = message;
        if (connectBtn) connectBtn.style.display = connected ? 'none' : 'block';
    }
}

// Test contract connection
async function testContractConnection() {
    try {
        console.log('Testing contract connection...');
        console.log('Contract address:', contractConfig.contractAddress);
        console.log('User account:', userAccount);
        
        // Check network
        const networkId = await web3.eth.net.getId();
        console.log('Connected to network ID:', networkId);
        
        // Check if we're on the right network (Sepolia = 11155111, Ganache = 1337 or 5777, etc.)
        if (networkId !== 11155111 && networkId !== 1337 && networkId !== 5777) {
            console.warn('You might be on the wrong network. Expected Sepolia (11155111), Ganache (1337), or Custom Ganache (5777), got:', networkId);
        }
        
        // Test if we can call a simple view function
        console.log('Testing admin() function...');
        const admin = await contract.methods.admin().call();
        console.log('Contract admin:', admin);
        
        console.log('Testing getCandidatesCount() function...');
        const count = await contract.methods.getCandidatesCount().call();
        console.log('Current candidate count:', count);
        
        // If there are candidates, test getting the first one
        if (count > 0) {
            try {
                console.log('Testing getCandidate(1) function...');
                const firstCandidate = await contract.methods.getCandidate(1).call();
                console.log('First candidate data:', firstCandidate);
                console.log('First candidate fields:', {
                    position: firstCandidate.position,
                    name1: firstCandidate.name1,
                    picture1: firstCandidate.picture1,
                    department: firstCandidate.department,
                    ballotNo: firstCandidate.ballotNo
                });
            } catch (err) {
                console.log('Could not get first candidate (might be deactivated):', err);
            }
        }
        
        console.log('Contract connection successful!');
    } catch (error) {
        console.error('Contract connection failed:', error);
        console.error('Error details:', {
            message: error.message,
            code: error.code,
            data: error.data
        });
        
        if (error.message.includes('contract')) {
            alert('Contract not found at this address. Please check if the contract is deployed to the correct network.');
        } else if (error.message.includes('network')) {
            alert('Network connection failed. Please check your MetaMask network settings.');
        } else {
            alert('Contract connection failed: ' + error.message);
        }
    }
}

// Update MetaMask connection status
function updateMetaMaskStatus(connected) {
    const statusDiv = document.getElementById('metamask-status');
    if (statusDiv) {
        statusDiv.className = `metamask-status ${connected ? 'connected' : 'disconnected'}`;
        statusDiv.textContent = connected ? 
            'MetaMask Connected' : 
            'Please install MetaMask and connect your wallet';
    }
}

// Prevent multiple simultaneous loads
let isLoadingCandidates = false;

// ========== FIXED LOAD CANDIDATES FUNCTION ==========
// Load candidates with position-based grouping
// In web3.js, update the loadCandidates function:

async function loadCandidates() {
    try {
        console.log('🔄 Loading candidates...');
        
        // CRITICAL: Initialize currentPositionIndex
        window.currentPositionIndex = 0;
        
        const candidatesDiv = document.getElementById('candidates');
        if (!candidatesDiv) return;

        // Show loading state
        candidatesDiv.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading candidates...</span>
                </div>
                <p class="mt-2 text-muted">Loading candidates...</p>
            </div>
        `;

        // Fetch candidates from API
        const response = await fetch('api/get_candidates.php');
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('📦 API Response:', data);

        if (data.success && data.positions) {
            window.allPositions = data.positions;
            console.log('✅ Positions loaded:', window.allPositions.length);
            console.log('🔢 Position names:', window.allPositions.map(p => p.position_name));
            
            if (window.allPositions.length === 0) {
                displayNoCandidates();
                return;
            }

            // Display first position
            console.log('🎯 Starting from position 0:', window.allPositions[0].position_name);
            displayPosition(0);
        } else {
            throw new Error(data.error || 'No positions data found');
        }
        
    } catch (error) {
        console.error('❌ Error loading candidates:', error);
        const candidatesDiv = document.getElementById('candidates');
        if (candidatesDiv) {
            candidatesDiv.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    Failed to load candidates: ${error.message}
                </div>
            `;
        }
    }
}
// Display candidates for a specific position

function displayPosition(positionIndex) {
    console.log('🎯 displayPosition called with index:', positionIndex);
    console.log('📋 All positions count:', window.allPositions.length);
    
    const candidatesDiv = document.getElementById('candidates');
    if (!candidatesDiv) {
        console.error('❌ candidatesDiv not found');
        return;
    }
    
    // Safety checks
    if (!window.allPositions || window.allPositions.length === 0) {
        console.error('❌ No positions available');
        return;
    }
    
    if (positionIndex < 0 || positionIndex >= window.allPositions.length) {
        console.error('❌ Invalid position index:', positionIndex, 'Max:', window.allPositions.length - 1);
        return;
    }

    const position = window.allPositions[positionIndex];
    
    // CRITICAL FIX: Update the current position index
    window.currentPositionIndex = positionIndex;
    
    console.log('✅ Updated currentPositionIndex to:', window.currentPositionIndex);
    console.log('📝 Displaying position:', position.position_name);
    console.log('👥 Candidates count:', position.candidates ? position.candidates.length : 0);

    // Update navigation buttons
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    
    if (prevBtn) {
        prevBtn.style.display = positionIndex > 0 ? 'block' : 'none';
        console.log('⬅️ Prev button:', prevBtn.style.display);
    }
    
    if (nextBtn) {
        const hasNext = positionIndex < window.allPositions.length - 1;
        nextBtn.style.display = 'block';
        if (hasNext) {
            const nextPositionName = window.allPositions[positionIndex + 1]?.position_name || 'Next';
            nextBtn.innerHTML = `Next: ${nextPositionName} <i class="fas fa-arrow-right"></i>`;
        } else {
            nextBtn.innerHTML = 'Review Votes <i class="fas fa-arrow-right"></i>';
        }
        console.log('➡️ Next button - hasNext:', hasNext, 'next position:', window.allPositions[positionIndex + 1]?.position_name);
    }

    // Build the HTML (your existing code)
    let html = `
        <div class="position-header text-center mb-4">
            <h3 class="text-primary mb-2">${position.position_name}</h3>
            <div class="position-progress mb-3">
                <small class="text-muted">
                    Position ${positionIndex + 1} of ${window.allPositions.length}
                </small>
            </div>
        </div>
        <div class="row g-4 justify-content-center">
    `;
    
    // Rest of your display code...
    const candidates = position.candidates || [];
    console.log('🎯 Rendering', candidates.length, 'candidates');
    
    if (candidates.length > 0) {
        candidates.forEach((candidate) => {
            const contractCandidateId = candidate.id;

            const imageUrl = candidate.picture1 ? 
                `uploads/${candidate.picture1}` : 
                'assets/images/default-candidate.jpg';
            
            const isElectionActive = window.electionActive !== false;
            const isSyncedToBlockchain = !!contractCandidateId;
            const canVote = isElectionActive && window.contract && window.userAccount && isSyncedToBlockchain;
            const showDetails = window.isAdmin === true;

            const buttonLabel = !canVote
                ? (window.electionActive === false ? 'Voting Closed' : 'Connect Wallet to Vote')
                : 'Vote for ' + candidate.name1.split(' ')[0];

            let buttonAttributes = `class="btn btn-primary btn-vote w-100" data-db-id="${candidate.id}" data-candidate-name="${candidate.name1}" data-position="${candidate.position}"`;
            buttonAttributes += ` data-candidate-id="${contractCandidateId}" onclick="voteForCandidate(${contractCandidateId}, '${candidate.position.replace(/'/g, "\\'")}')"`;

            if (!canVote) {
                buttonAttributes += ' disabled';
            }
            
            html += `
                <div class="col-md-6 col-lg-4">
                    <div class="candidate-card card h-100 shadow-sm border-0">
                        <div class="card-body text-center p-4">
                            <div class="candidate-image mb-3">
                                <img src="${imageUrl}" 
                                     alt="${candidate.name1}" 
                                     class="rounded-circle"
                                     style="width: 120px; height: 120px; object-fit: cover; border: 3px solid #e9ecef;"
                                     onerror="this.src='assets/images/default-candidate.jpg'">
                            </div>
                            <h5 class="card-title mb-2">${candidate.name1}</h5>
                            <p class="text-muted mb-2">
                                <i class="fas fa-hashtag"></i> Ballot ${candidate.ballotNo}
                            </p>
                            <button ${buttonAttributes}>
                                ${buttonLabel}
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });
    } else {
        html += `
            <div class="col-12 text-center">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    No candidates found for this position.
                </div>
            </div>
        `;
    }
    
    html += '</div>';
    candidatesDiv.innerHTML = html;
    
    console.log('✅ Successfully displayed position:', position.position_name);
    
    // Update voting progress
    updateVotingProgress();
}

// Navigation functions
let isNavigating = false; // Prevent multiple rapid clicks

function nextPosition() {
    if (isNavigating) {
        console.log('⏸️ Navigation already in progress, ignoring click');
        return;
    }
    
    console.log('🔄 nextPosition called');
    console.log('Current index:', window.currentPositionIndex);
    console.log('Total positions:', window.allPositions ? window.allPositions.length : 0);
    console.log('All position names:', window.allPositions ? window.allPositions.map((p, i) => `${i}: ${p.position_name}`).join(', ') : 'none');
    
    if (!window.allPositions || window.allPositions.length === 0) {
        console.log('❌ No positions loaded yet');
        return;
    }
    
    // Check if we can go to next position
    if (window.currentPositionIndex < window.allPositions.length - 1) {
        const nextIndex = window.currentPositionIndex + 1;
        console.log('➡️ Moving to next position:', nextIndex, '-', window.allPositions[nextIndex]?.position_name);
        isNavigating = true;
        displayPosition(nextIndex);
        // Reset navigation lock after a short delay
        setTimeout(() => {
            isNavigating = false;
        }, 300);
    } else {
        console.log('🏁 All positions viewed - showing review page');
        showReviewPage();
    }
}

function prevPosition() {
    if (isNavigating) {
        console.log('⏸️ Navigation already in progress, ignoring click');
        return;
    }
    
    console.log('🔄 prevPosition called');
    console.log('Current index:', window.currentPositionIndex);
    
    if (!window.allPositions || window.allPositions.length === 0) {
        console.log('❌ No positions loaded yet');
        return;
    }
    
    if (window.currentPositionIndex > 0) {
        const prevIndex = window.currentPositionIndex - 1;
        console.log('⬅️ Moving to previous position:', prevIndex, '-', window.allPositions[prevIndex]?.position_name);
        isNavigating = true;
        displayPosition(prevIndex);
        // Reset navigation lock after a short delay
        setTimeout(() => {
            isNavigating = false;
        }, 300);
    }
}

// Enhanced revert reason decoder with better RPC error handling
async function decodeRevertReason(err) {
	try {
		if (!err) return null;
		
		// Handle MetaMask Internal JSON-RPC errors specifically
		if (err.code === -32603 && err.message === 'Internal JSON-RPC error.') {
			console.warn('🔧 MetaMask Internal JSON-RPC error detected');
			
			// Try to extract more specific error from data
			if (err.data && err.data.message) {
				return err.data.message;
			}
			
			// Common causes of -32603 errors
			return 'Network connectivity issue or gas estimation failed. Please try again.';
		}
		
		// Handle other common RPC errors
		if (err.code === 4001) return 'Transaction rejected by user';
		if (err.code === -32000) return 'Insufficient funds for gas';
		if (err.code === -32002) return 'Transaction already pending';
		if (err.code === -32005) return 'Transaction limit exceeded';
		
		// Try to decode revert reason from hex data
		let hex = null;
		if (typeof err === 'string') {
			hex = err;
		} else if (err.data) {
			if (typeof err.data === 'string') hex = err.data;
			else {
				const v = Object.values(err.data)[0];
				hex = v && (v.data || v);
			}
		} else {
			const m = (err.message || err.stack || '').match(/0x[0-9a-fA-F]+/);
			hex = m ? m[0] : null;
		}
		
		if (!hex) {
			// Return a more user-friendly error message
			return err.message || 'Transaction failed';
		}
		
		const REVERT_SELECTOR = '0x08c379a0';
		const idx = hex.indexOf(REVERT_SELECTOR);
		if (idx === -1) return err.message || 'Transaction failed';
		
		// selector (4 bytes) + offset (32 bytes) + length (32 bytes) = 4 + 32 + 32 = 68 bytes => 136 hex chars
		const reasonHex = '0x' + hex.slice(idx + 138);
		try { 
			return web3.utils.hexToUtf8(reasonHex); 
		} catch (e) { 
			try {
				return web3.utils.hexToAscii(reasonHex);
			} catch (e2) {
				return err.message || 'Transaction failed';
			}
		}
	} catch (e) {
		console.error('decodeRevertReason failed', e, err);
		return err.message || 'Unknown error occurred';
	}
}

// Disable/enable vote controls for a candidate so users can't double-click
function setVoteButtonState(candidateId, disabled) {
	try {
		console.log(`🔄 Setting vote button state for candidate ${candidateId}:`, disabled ? 'DISABLED' : 'ENABLED');
		
		// Primary selector: use data-candidate-id attribute
		let btn = document.querySelector(`button[data-candidate-id="${candidateId}"]`);
		
		if (!btn) {
			console.warn(`⚠️ Button not found with data-candidate-id="${candidateId}", trying fallback selectors...`);
			
			// Fallback 1: look for button with onclick containing the candidateId
			btn = document.querySelector(`button[onclick*="voteForCandidate(${candidateId}"]`);
			
			if (!btn) {
				// Fallback 2: search through all vote buttons
				const allVoteButtons = document.querySelectorAll('.btn-vote');
				console.log(`🔍 Searching through ${allVoteButtons.length} vote buttons...`);
				
				allVoteButtons.forEach((voteBtn, index) => {
					const onclickAttr = voteBtn.getAttribute('onclick');
					console.log(`Button ${index}:`, onclickAttr);
					
					if (onclickAttr && onclickAttr.includes(`voteForCandidate(${candidateId}`)) {
						btn = voteBtn;
						console.log(`✅ Found matching button via onclick attribute`);
					}
				});
			}
		}
		
		if (btn) {
			console.log(`✅ Found vote button for candidate ${candidateId}`);
			
			btn.disabled = !!disabled;
			
			if (disabled) {
				// Store original button content
				if (!btn.dataset.originalContent) {
					btn.dataset.originalContent = btn.innerHTML;
				}
				
				btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
				btn.classList.add('btn-secondary');
				btn.classList.remove('btn-primary');
				console.log('🔒 Button disabled and showing processing state');
			} else {
				// Restore original button content
				if (btn.dataset.originalContent) {
					btn.innerHTML = btn.dataset.originalContent;
					delete btn.dataset.originalContent;
				} else {
					// Fallback: reconstruct button text
					const candidateName = btn.getAttribute('data-candidate-name') || 'Candidate';
					btn.innerHTML = `Vote for ${candidateName.split(' ')[0]}`;
				}
				
				btn.classList.add('btn-primary');
				btn.classList.remove('btn-secondary');
				console.log('🔓 Button enabled and restored to original state');
			}
		} else {
			console.error(`❌ Could not find vote button for candidate ${candidateId}`);
			console.log('Available buttons:', document.querySelectorAll('.btn-vote'));
		}
	} catch (e) { 
		console.error('❌ Error updating vote button state:', e);
	}
}

// Refresh candidates UI if a function exists, otherwise do a simple reload of candidate list area
async function refreshCandidatesIfAvailable() {
	if (typeof loadCandidates === 'function') {
		try { await loadCandidates(); return; } catch(e) { console.warn('loadCandidates failed', e); }
	}
	// fallback: reload the page area (avoid full page reload to keep wallet connections)
	try { if (typeof updateCandidateList === 'function') updateCandidateList(); } catch(e) { /* noop */ }
}

// Simple and robust voting function with position parameter support
async function performVote(candidateId, position) {
    console.log('🗳️ Simple vote for candidate:', candidateId, 'for position:', position);
    
    try {
        // Basic validation
        if (!position) {
            throw new Error('Position is required for voting');
        }
        
        if (!web3 || !contract) {
            throw new Error('Web3 or contract not initialized');
        }
        
        // Get connected account
        const accounts = await web3.eth.getAccounts();
        const account = accounts[0];
        if (!account) {
            throw new Error('Please connect your wallet');
        }
        
        console.log('✅ Voting with account:', account);
        
        // Get candidate data from contract
        let candidate;
        try {
            candidate = await contract.methods.candidates(candidateId).call();
            console.log('📊 Contract candidate data:', candidate);
            
            // Check if candidate ID is valid (greater than 0)
            const candidateIdFromContract = candidate.id || candidate[0];
            if (!candidateIdFromContract || candidateIdFromContract == 0) {
                throw new Error(`Candidate ID ${candidateId} does not exist in the smart contract`);
            }
            
            // Verify candidate is running for the specified position
            // Read position from candidateToPosition mapping (most reliable)
            const candidatePosition = await contract.methods.candidateToPosition(candidateId).call();
            console.log(`📍 Position check: Frontend="${position}" vs Contract="${candidatePosition}"`);
            console.log(`📍 Position lengths: Frontend=${position.length} vs Contract=${candidatePosition.length}`);
            console.log(`📍 Position bytes: Frontend="${position.charCodeAt(0)}" vs Contract="${candidatePosition.charCodeAt(0)}"`);
            
            if (candidatePosition.trim().toLowerCase() !== position.trim().toLowerCase()) {
                throw new Error(`Candidate is not running for position: "${position}". They are running for: "${candidatePosition}"`);
            }
            
            console.log('✅ Valid candidate for position:', position);
        } catch (contractErr) {
            console.error('❌ Candidate validation failed:', contractErr);
            throw new Error(`Candidate validation failed: ${contractErr.message || 'Unknown error'}`);
        }
        
        // Check if election is active
        const isElectionActive = await contract.methods.electionActive().call();
        if (!isElectionActive) {
            throw new Error('Election is currently closed. Please wait for admin to open voting.');
        }
        
        // Get current election ID
        const currentElectionId = await contract.methods.currentElectionId().call();
        console.log('🆔 Current Election ID:', currentElectionId);
        
        // Check if user has already voted for this position in current election using the public getter
        const hasVoted = await contract.methods.hasVotedForPositionInCurrentElection(account, position).call();
        if (hasVoted) {
            throw new Error(`You have already voted for the position: ${position} in election session ${currentElectionId}`);
        }
        
        console.log('✅ User has not voted for position', position, 'in current election session');
		
		// Estimate gas with multiple retries - MUST pass position parameter
		        let gasEstimate;
        for (let attempt = 1; attempt <= 3; attempt++) {
            try {
                console.log(`⛽ Gas estimation attempt ${attempt}...`);
                // IMPORTANT: vote() now takes TWO parameters: candidateId and position
                gasEstimate = await contract.methods.vote(candidateId, position).estimateGas({
					from: account,
					value: '0x0' // Explicit zero value
				});
				console.log('✅ Gas estimate:', gasEstimate);
				break;
            } catch (gasErr) {
				console.error(`❌ Gas estimation failed (attempt ${attempt}):`, gasErr);
				
				if (gasErr.code === -32603 && attempt < 3) {
					console.log('🔄 Retrying gas estimation...');
					await new Promise(resolve => setTimeout(resolve, 1000 * attempt));
					continue;
				}
				
				// If all retries failed or different error
				if (gasErr.message.includes('revert')) {
					throw new Error('Transaction would fail: ' + gasErr.message);
				}
				throw new Error('Gas estimation failed. Please try again.');
			}
		}
		
		// Send transaction using contract method with BOTH parameters
		        console.log('📤 Sending vote transaction with candidateId:', candidateId, 'position:', position);
        showToast('Sending vote...', 'info');

        const receipt = await contract.methods.vote(candidateId, position).send({
            from: account,
            gas: Math.floor(gasEstimate * 1.2) // 20% buffer
        });
		
		console.log('✅ Vote successful:', receipt.transactionHash);
		showToast('Vote recorded successfully!', 'success');
		
		// Log vote to database
		        try {
            await logVoteToDatabase(candidateId, position, receipt);
		} catch (logError) {
			console.warn('⚠️ Failed to log vote to database:', logError);
			// Don't fail the vote if logging fails
		}
		
		return receipt;
		
	} catch (error) {
		console.error('💥 performVote error:', error);
		showToast(error.message || 'Voting failed', 'error');
		throw error;
	}
}

// Enhanced voting function that uses performVote with button state management
async function voteForCandidate(candidateId, position = null) {
	console.log('🗳️ voteForCandidate called - delegating to performVote');
	
	// Disable vote button immediately
	setVoteButtonState(candidateId, true);
	
	try {
		// Use the robust performVote function
		const receipt = await performVote(candidateId, position);
		
		// Refresh UI after successful vote
		setTimeout(async () => {
			try {
				await refreshCandidatesIfAvailable();
				console.log('✅ UI refreshed after successful vote');
			} catch (refreshErr) {
				console.warn('⚠️ Failed to refresh UI after vote:', refreshErr);
			}
		}, 1000);
		
		return receipt;
		
	} catch (error) {
		console.error('❌ voteForCandidate failed:', error);
		// Error is already shown by performVote
	} finally {
		// Always re-enable the vote button
		setVoteButtonState(candidateId, false);
	}
}

// Update voting progress display
function updateVotingProgress() {
    const progressContainer = document.getElementById('voting-progress');
    if (!progressContainer) return;

    const totalCount = window.allPositions ? window.allPositions.length : 0;
    const currentPosition = window.currentPositionIndex + 1;
    
    const percentage = totalCount > 0 ? Math.round((currentPosition / totalCount) * 100) : 0;
    
    progressContainer.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <small class="text-muted">Voting Progress</small>
            <small class="text-muted">${currentPosition}/${totalCount} positions</small>
        </div>
        <div class="progress" style="height: 8px;">
            <div class="progress-bar bg-success" role="progressbar" 
                 style="width: ${percentage}%" 
                 aria-valuenow="${percentage}" aria-valuemin="0" aria-valuemax="100">
            </div>
        </div>
        <small class="text-muted d-block mt-1">
            ${currentPosition === totalCount ? 'All positions reviewed - Click "Review Votes" to continue' : 'Viewing position ' + currentPosition + ' of ' + totalCount}
        </small>
    `;
}

// Review page (when all positions are viewed)
// Review page (when all positions are viewed)
function showReviewPage() {
    const candidatesDiv = document.getElementById('candidates');
    candidatesDiv.innerHTML = `
        <div class="text-center py-5">
            <i class="fas fa-clipboard-check fa-3x text-success mb-3"></i>
            <h3 class="text-success mb-3">Review Complete!</h3>
            <p class="text-muted mb-4">You have reviewed all positions. You can:</p>
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <button class="btn btn-outline-primary" onclick="goBackToVoting()">
                    <i class="fas fa-edit"></i> Review & Change Votes
                </button>
                <button class="btn btn-success" onclick="confirmVotes()">
                    <i class="fas fa-check-circle"></i> Confirm & Submit All Votes
                </button>
            </div>
        </div>
    `;
    
    // Hide navigation buttons on review page
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    if (prevBtn) prevBtn.style.display = 'none';
    if (nextBtn) nextBtn.style.display = 'none';
}

// Go back to voting from review page
function goBackToVoting() {
    console.log('↩️ Going back to voting from review page');
    displayPosition(0); // Start from first position
    
    // Show navigation buttons again
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    if (prevBtn) prevBtn.style.display = 'none'; // Hide prev on first position
    if (nextBtn) nextBtn.style.display = 'block';
}

// Confirm and submit all votes
function confirmVotes() {
    console.log('✅ Confirming and submitting all votes');
    // Add your vote submission logic here
    showToast('All votes submitted successfully!', 'success');
    
    // Optional: Redirect to confirmation page
    // window.location.href = 'pages/vote_confirmation.php';
}

// Initialize navigation buttons
document.addEventListener('DOMContentLoaded', function() {
    // Add event listeners for navigation buttons
    // Use event delegation to handle clicks on button or its children (icons)
    document.addEventListener('click', function(e) {
        // Check if the clicked element or its parent is the next button
        const nextBtn = e.target.closest('#next-btn');
        const prevBtn = e.target.closest('#prev-btn');
        
        if (nextBtn) {
            e.preventDefault();
            e.stopPropagation();
            console.log('🖱️ Next button clicked');
            nextPosition();
        } else if (prevBtn) {
            e.preventDefault();
            e.stopPropagation();
            console.log('🖱️ Prev button clicked');
            prevPosition();
        }
    });
    
    // Load candidates when page loads
    loadCandidates();
});

// Helper: ensure connected wallet matches registered address
function ensureWalletMatches() {
    if (!window.registeredAddress) {
        alert('No registered blockchain address found for your account. Please re-register or contact admin.');
        return false;
    }
    if (!window.userAccount) {
        alert('Please connect MetaMask first.');
        return false;
    }
    if (window.userAccount.toLowerCase() !== window.registeredAddress.toLowerCase()) {
        alert('Connected wallet does not match your registered address. Switch account in MetaMask.');
        return false;
    }
    return true;
}

// Comprehensive system status check
window.checkSystemStatus = function() {
	console.log('🔍 SYSTEM STATUS CHECK...');
	console.log('='.repeat(50));
	
	// Check Web3
	console.log('1. WEB3 STATUS:');
	console.log('  - web3 exists:', !!web3);
	console.log('  - web3 version:', web3?.version);
	console.log('  - current provider:', web3?.currentProvider?.constructor?.name);
	
	// Check Contract
	console.log('2. CONTRACT STATUS:');
	console.log('  - contract exists:', !!contract);
	console.log('  - contract address:', contract?.options?.address);
	console.log('  - contractConfig exists:', !!contractConfig);
	console.log('  - contractConfig address:', contractConfig?.contractAddress);
	
	// Check Account
	console.log('3. ACCOUNT STATUS:');
	console.log('  - userAccount:', userAccount);
	console.log('  - window.userAccount:', window.userAccount);
	
	// Check Buttons
	console.log('4. BUTTON STATUS:');
	const buttons = document.querySelectorAll('.btn-vote');
	console.log('  - vote buttons found:', buttons.length);
	buttons.forEach((btn, i) => {
		console.log(`  - Button ${i}:`, {
			candidateId: btn.getAttribute('data-candidate-id'),
			onclick: btn.getAttribute('onclick')?.substring(0, 50) + '...',
			disabled: btn.disabled
		});
	});
	
	console.log('='.repeat(50));
};

// Check what candidates exist in the smart contract
window.checkContractCandidates = async function() {
	console.log('🔍 CHECKING CONTRACT CANDIDATES...');
	
	if (!contract) {
		console.error('❌ Contract not initialized');
		return;
	}
	
	try {
		// Get candidate count
		const candidateCount = await contract.methods.candidateCount().call();
		console.log('📊 Total candidates in contract:', candidateCount);
		
		// Check each candidate
		for (let i = 1; i <= candidateCount; i++) {
			try {
				const candidate = await contract.methods.candidates(i).call();
				console.log(`📋 Contract Candidate ${i}:`, {
					id: candidate.id || candidate[0],
					name: candidate.name1 || candidate[2],
					position: candidate.position || candidate[1],
					ballotNo: candidate.ballotNo || candidate[5],
					active: candidate.active || candidate[7]
				});
			} catch (err) {
				console.log(`❌ Candidate ${i} not found:`, err.message);
			}
		}
		
		return candidateCount;
	} catch (error) {
		console.error('❌ Failed to check contract candidates:', error);
		return null;
	}
};

// Admin function to start new election (now works with updated contract)
window.startNewElection = async function() {
	console.log('🗳️ STARTING NEW ELECTION...');
	
	if (!contract) {
		console.error('❌ Contract not initialized');
		return false;
	}
	
	if (!window.userAccount) {
		console.error('❌ No wallet connected');
		return false;
	}
	
	try {
		// Confirm starting new election
		const confirmStart = confirm('Start a new election? This will:\n\n• Clear all previous votes\n• Reset voting records\n• Allow all users to vote again\n• Start a new election session\n\nContinue?');
		if (!confirmStart) {
			console.log('❌ New election cancelled by admin');
			return false;
		}
		
		console.log('📤 Starting new election session...');
		showToast('Starting new election...', 'info');
		
		// Call contract method to start new election
		const receipt = await contract.methods.startNewElection().send({
			from: window.userAccount
		});
		
		console.log('✅ New election started:', receipt.transactionHash);
		showToast('New election started! All users can vote again.', 'success');
		
		// Refresh the UI
		setTimeout(async () => {
			try {
				await refreshCandidatesIfAvailable();
				console.log('✅ UI refreshed after starting new election');
			} catch (refreshErr) {
				console.warn('⚠️ Failed to refresh UI after new election:', refreshErr);
			}
		}, 1000);
		
		return true;
		
	} catch (error) {
		console.error('❌ Failed to start new election:', error);
		showToast('Failed to start new election: ' + error.message, 'error');
		return false;
	}
};

// Admin function to toggle election status
window.toggleElection = async function() {
	console.log('🔄 TOGGLING ELECTION STATUS...');
	
	if (!contract) {
		console.error('❌ Contract not initialized');
		return false;
	}
	
	if (!window.userAccount) {
		console.error('❌ No wallet connected');
		return false;
	}
	
	try {
		// Get current status
		const currentStatus = await contract.methods.electionActive().call();
		const newStatus = !currentStatus;
		
		const confirmToggle = confirm(`${newStatus ? 'Open' : 'Close'} the election?\n\nCurrent status: ${currentStatus ? 'Open' : 'Closed'}\nNew status: ${newStatus ? 'Open' : 'Closed'}`);
		if (!confirmToggle) {
			console.log('❌ Election toggle cancelled by admin');
			return false;
		}
		
		console.log('📤 Toggling election status...');
		showToast(`${newStatus ? 'Opening' : 'Closing'} election...`, 'info');
		
		// Call contract method to toggle election
		const receipt = await contract.methods.toggleElection().send({
			from: window.userAccount
		});
		
		console.log('✅ Election status toggled:', receipt.transactionHash);
		showToast(`Election ${newStatus ? 'opened' : 'closed'} successfully!`, 'success');
		
		return true;
		
	} catch (error) {
		console.error('❌ Failed to toggle election:', error);
		showToast('Failed to toggle election: ' + error.message, 'error');
		return false;
	}
};

// Check if user can vote and provide helpful information
window.checkVotingEligibility = async function(userAddress, position) {
	console.log('🔍 CHECKING VOTING ELIGIBILITY...');
	
	if (!contract) {
		console.error('❌ Contract not initialized');
		return { canVote: false, reason: 'Contract not initialized' };
	}
	
	try {
		// Check if election is active
		const isElectionActive = await contract.methods.electionActive().call();
		if (!isElectionActive) {
			return { 
				canVote: false, 
				reason: 'Election is currently closed',
				solution: 'Wait for admin to activate the election'
			};
		}
		
		// Get current election ID and check if user has voted
		const currentElectionId = await contract.methods.currentElectionId().call();
		const hasVoted = await contract.methods.hasVotedInElection(currentElectionId, userAddress, position).call();
		if (hasVoted) {
			return { 
				canVote: false, 
				reason: `Already voted for position: ${position} in election session ${currentElectionId}`,
				solution: 'You can vote again when admin starts a new election session'
			};
		}
		
		return { 
			canVote: true, 
			reason: 'Eligible to vote',
			solution: null
		};
		
	} catch (error) {
		console.error('❌ Failed to check voting eligibility:', error);
		return { 
			canVote: false, 
			reason: 'Error checking eligibility: ' + error.message,
			solution: 'Try refreshing the page or reconnecting your wallet'
		};
	}
};

// Helper function to explain voting limitations
window.explainVotingLimitation = function() {
	const message = `
🗳️ VOTING SYSTEM EXPLANATION:

Current Limitation:
• This smart contract allows only ONE vote per position per wallet address
• Once you vote, you cannot vote again for that position
• This is permanent until a new contract is deployed

Solutions for Fresh Elections:
1. Deploy a new smart contract (recommended)
2. Use different wallet addresses for testing
3. Modify the smart contract to include election sessions

For Production Use:
• Smart contract should include election session management
• Admin should be able to reset voting records
• Each election cycle should be independent

Current Status: One-time voting per position per wallet
	`;
	
	console.log(message);
	alert(message.trim());
};

// Check current election status and session
window.checkElectionStatus = async function() {
	console.log('📊 CHECKING ELECTION STATUS...');
	
	if (!contract) {
		console.error('❌ Contract not initialized');
		return;
	}
	
	try {
		// Get comprehensive election info
		const electionInfo = await contract.methods.getCurrentElectionInfo().call();
		const electionId = electionInfo.electionId || electionInfo[0];
		const isActive = electionInfo.active || electionInfo[1];
		const totalVotes = electionInfo.totalVotes || electionInfo[2];
		
		console.log('🗳️ Election Status:');
		console.log('  - Election ID:', electionId);
		console.log('  - Active:', isActive);
		console.log('  - Total Votes:', totalVotes);
		
		// Show user-friendly status
		const statusMessage = `
🗳️ ELECTION STATUS:

Election ID: ${electionId}
Status: ${isActive ? '🟢 OPEN' : '🔴 CLOSED'}
Total Votes: ${totalVotes}

${isActive ? 'Users can vote now!' : 'Voting is currently disabled.'}
		`;
		
		console.log(statusMessage);
		showToast(`Election ${isActive ? 'is OPEN' : 'is CLOSED'} (ID: ${electionId}, Votes: ${totalVotes})`, isActive ? 'success' : 'warning');
		
		return { 
			electionId: electionId,
			active: isActive, 
			totalVotes: totalVotes 
		};
		
	} catch (error) {
		console.error('❌ Failed to check election status:', error);
		showToast('Failed to check election status', 'error');
		return null;
	}
};

// Debug function to check current voting status
window.debugVotingStatus = async function(userAddress, position) {
	console.log('🔍 DEBUGGING VOTING STATUS...');
	
	// First check if contract is properly initialized
	console.log('🔧 Contract Debug Info:');
	console.log('  - contract object:', !!contract);
	console.log('  - contract methods:', contract ? Object.keys(contract.methods).slice(0, 10) : 'N/A');
	console.log('  - userAddress:', userAddress);
	console.log('  - position:', position);
	
	if (!contract) {
		console.error('❌ Contract not initialized');
		console.log('💡 Try running: await setupWeb3()');
		return;
	}
	
	if (!userAddress) {
		console.error('❌ User address not available');
		console.log('💡 Try connecting your wallet first');
		return;
	}
	
	try {
		// Check if the methods exist
		console.log('🔍 Available contract methods:');
		const availableMethods = Object.keys(contract.methods);
		console.log('  - electionActive:', availableMethods.includes('electionActive'));
		console.log('  - currentElectionId:', availableMethods.includes('currentElectionId'));
		console.log('  - hasVotedInElection:', availableMethods.includes('hasVotedInElection'));
		console.log('  - hasVotedForPosition:', availableMethods.includes('hasVotedForPosition'));
		
		// Try to check election status
		let isActive, currentElectionId;
		
		try {
			isActive = await contract.methods.electionActive().call();
			console.log('✅ Election Active:', isActive);
		} catch (e) {
			console.error('❌ Failed to get electionActive:', e.message);
			console.log('⚠️ This function might not exist in your deployed contract');
		}
		
		try {
			currentElectionId = await contract.methods.currentElectionId().call();
			console.log('✅ Current Election ID:', currentElectionId);
		} catch (e) {
			console.error('❌ Failed to get currentElectionId:', e.message);
			console.log('⚠️ This function might not exist in your deployed contract');
		}
		
		// Check voting status
		let hasVotedInCurrent, hasVotedLegacy;
		
		if (currentElectionId !== undefined) {
			try {
				hasVotedInCurrent = await contract.methods.hasVotedInElection(currentElectionId, userAddress, position).call();
				console.log('✅ Has voted in current election:', hasVotedInCurrent);
			} catch (e) {
				console.error('❌ Failed to check hasVotedInElection:', e.message);
			}
		}
		
		try {
			hasVotedLegacy = await contract.methods.hasVotedForPosition(userAddress, position).call();
			console.log('✅ Has voted (legacy check):', hasVotedLegacy);
		} catch (e) {
			console.error('❌ Failed to check hasVotedForPosition:', e.message);
		}
		
		// Show recommendations
		console.log('\n🎯 RECOMMENDATIONS:');
		if (isActive === false) {
			console.log('⚠️ ISSUE: Election is closed');
			console.log('💡 SOLUTION: Admin should call toggleElection() or setElectionActive(true)');
		} else if (hasVotedInCurrent === true) {
			console.log('⚠️ ISSUE: User has already voted in current election session');
			console.log('💡 SOLUTION: Admin should call startNewElection() to reset votes');
		} else if (hasVotedLegacy === true) {
			console.log('⚠️ ISSUE: Legacy voting record exists');
			console.log('💡 SOLUTION: This might be causing the error - try startNewElection()');
		} else if (isActive === true && hasVotedInCurrent === false) {
			console.log('✅ User should be able to vote!');
		} else {
			console.log('❓ Unable to determine voting status - check contract deployment');
		}
		
	} catch (error) {
		console.error('❌ Failed to debug voting status:', error);
		console.log('💡 Possible solutions:');
		console.log('  1. Check if contract is deployed at the correct address');
		console.log('  2. Verify ABI matches the deployed contract');
		console.log('  3. Try refreshing the page and reconnecting wallet');
	}
};

// Log vote to database for history tracking
async function logVoteToDatabase(candidateId, position, receipt) {
	try {
		// Get candidate info
		const candidate = await contract.methods.candidates(candidateId).call();
		const candidateName = candidate.name1 || candidate[2];
		
		const voteData = {
			candidate_id: candidateId,
			contract_candidate_id: candidateId,
			position: position || candidate.position || candidate[1],
			candidate_name: candidateName,
			transaction_hash: receipt.transactionHash,
			block_number: receipt.blockNumber,
			gas_used: receipt.gasUsed,
			gas_price: receipt.effectiveGasPrice || receipt.gasPrice,
			// IMPORTANT: use the DB election id exposed from PHP, so votes match results.php
			election_id: (typeof window.currentDbElectionId === 'number' && !isNaN(window.currentDbElectionId))
				? window.currentDbElectionId
				: null
		};
		
		// Use explicit API endpoint to avoid path resolution issues
		const apiEndpoint = 'http://localhost/OPS/api/log_vote.php';
		
		console.log('📤 Logging vote to database via:', apiEndpoint);
		console.log('📋 Vote data:', voteData);
		
		const response = await fetch(apiEndpoint, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
			},
			credentials: 'include',
			body: JSON.stringify(voteData)
		});
		
		// Check if response is valid JSON
		const contentType = response.headers.get('content-type');
		if (!contentType || !contentType.includes('application/json')) {
			console.warn('⚠️ Response is not JSON. Status:', response.status);
			console.warn('Response text:', await response.text());
			return;
		}
		
		const result = await response.json();
		if (!result.success) {
			console.warn('⚠️ API returned success=false:', result);
			return;
		}
		
		console.log('✅ Vote logged to database:', result);
		
	} catch (error) {
		console.error('❌ Failed to log vote to database:', error);
		// Don't throw - just log warning since vote was already recorded on blockchain
	}
}

// Simple contract verification function
window.checkContract = async function() {
	console.log('🔧 CONTRACT VERIFICATION...');
	
	console.log('📊 Basic Info:');
	console.log('  - Contract object exists:', !!contract);
	console.log('  - Contract address:', contractConfig?.contractAddress);
	console.log('  - Web3 initialized:', !!web3);
	console.log('  - User account:', window.userAccount);
	
	if (!contract) {
		console.log('❌ Contract not initialized');
		console.log('💡 Try running: await setupWeb3()');
		return;
	}
	
	console.log('📋 Available Methods:');
	const methods = Object.keys(contract.methods);
	console.log('  - Total methods:', methods.length);
	console.log('  - Methods:', methods.slice(0, 15).join(', '));
	
	// Test basic contract call
	try {
		const candidateCount = await contract.methods.candidateCount().call();
		console.log('✅ Contract is responsive - Candidate count:', candidateCount);
	} catch (error) {
		console.error('❌ Contract call failed:', error.message);
		console.log('💡 Check if contract is deployed at the correct address');
	}
};

// Admin verification system removed - users can vote for any candidate without verification requirement

// Verify that database candidates match contract candidates
window.verifyDatabaseContractSync = async function() {
	console.log('🔄 VERIFYING DATABASE-CONTRACT SYNC...');
	
	if (!contract) {
		console.error('❌ Contract not initialized');
		return;
	}
	
	try {
		// Get candidates from database (frontend)
		const dbCandidates = window.allPositions ? 
			window.allPositions.flatMap(pos => pos.candidates || []) : [];
		
		console.log('📊 Database candidates:', dbCandidates.length);
		
		// Get candidates from contract
		const candidateCount = await contract.methods.candidateCount().call();
		console.log('📊 Contract candidates:', candidateCount);
		
		// Compare each candidate
		for (let i = 0; i < Math.max(dbCandidates.length, candidateCount); i++) {
			const dbCandidate = dbCandidates[i];
			const contractId = i + 1;
			
			if (dbCandidate && contractId <= candidateCount) {
				try {
					const contractCandidate = await contract.methods.candidates(contractId).call();
					console.log(`✅ Match ${contractId}:`, {
						db: `${dbCandidate.name1} (DB ID: ${dbCandidate.id})`,
						contract: `${contractCandidate.name1 || contractCandidate[2]} (Contract ID: ${contractId})`
					});
				} catch (err) {
					console.log(`❌ Contract candidate ${contractId} missing`);
				}
			} else if (dbCandidate) {
				console.log(`⚠️ DB candidate exists but no contract candidate: ${dbCandidate.name1}`);
			} else {
				console.log(`⚠️ Contract candidate ${contractId} exists but no DB candidate`);
			}
		}
		
	} catch (error) {
		console.error('❌ Sync verification failed:', error);
	}
};

// Debug candidate data structure
window.debugCandidate = async function(candidateId = 1) {
	console.log('🔍 DEBUGGING CANDIDATE DATA...');
	
	if (!contract) {
		console.error('❌ Contract not initialized');
		return;
	}
	
	try {
		const candidate = await contract.methods.candidates(candidateId).call();
		console.log('📊 Raw candidate data:', candidate);
		console.log('📊 Candidate structure:');
		console.log('  - ID (0):', candidate[0] || candidate.id);
		console.log('  - Position (1):', candidate[1] || candidate.position);
		console.log('  - Name (2):', candidate[2] || candidate.name1);
		console.log('  - Picture (3):', candidate[3] || candidate.picture1);
		console.log('  - Department (4):', candidate[4] || candidate.department);
		console.log('  - Ballot (5):', candidate[5] || candidate.ballotNo);
		console.log('  - Vote Count (6):', candidate[6] || candidate.voteCount);
		console.log('  - Active (7):', candidate[7] || candidate.active);
		
		return candidate;
	} catch (error) {
		console.error('❌ Failed to get candidate:', error);
		return null;
	}
};

// Test the new performVote function directly
window.testPerformVote = async function(candidateId = 1) {
	console.log('🧪 TESTING PERFORMVOTE FUNCTION...');
	console.log('Candidate ID:', candidateId);
	
	// First debug the candidate
	await debugCandidate(candidateId);
	
	try {
		const receipt = await performVote(candidateId);
		console.log('✅ performVote succeeded:', receipt.transactionHash);
		return receipt;
	} catch (error) {
		console.error('❌ performVote failed:', error);
		return null;
	}
};

// Test voting function with detailed logging
window.testVoting = async function(candidateId = 1) {
	console.log('🧪 TESTING VOTING FUNCTION...');
	console.log('Candidate ID:', candidateId);
	
	// First check system status
	checkSystemStatus();
	
	try {
		await voteForCandidate(candidateId);
	} catch (error) {
		console.error('❌ Test voting failed:', error);
	}
};

// Debug function to test button state management
window.debugVoteButtons = function() {
	console.log('🔍 DEBUGGING VOTE BUTTONS...');
	
	const allButtons = document.querySelectorAll('.btn-vote');
	console.log(`Found ${allButtons.length} vote buttons:`);
	
	allButtons.forEach((btn, index) => {
		console.log(`Button ${index}:`, {
			candidateId: btn.getAttribute('data-candidate-id'),
			candidateName: btn.getAttribute('data-candidate-name'),
			position: btn.getAttribute('data-position'),
			onclick: btn.getAttribute('onclick'),
			disabled: btn.disabled,
			innerHTML: btn.innerHTML.substring(0, 50) + '...'
		});
	});
	
	// Test setting button state for first candidate
	if (allButtons.length > 0) {
		const firstBtn = allButtons[0];
		const candidateId = firstBtn.getAttribute('data-candidate-id');
		if (candidateId) {
			console.log(`Testing button state for candidate ${candidateId}...`);
			setVoteButtonState(candidateId, true);
			setTimeout(() => {
				setVoteButtonState(candidateId, false);
				console.log('Button state test completed');
			}, 2000);
		}
	}
};

// Initialize Web3 when page loads
window.addEventListener('load', initWeb3);

// Also attempt to render candidates from DB on initial page load,
// so users see candidates even before connecting a wallet
document.addEventListener('DOMContentLoaded', function() {
    try { loadCandidates(); } catch (e) { console.warn('Initial candidates load failed:', e); }
});
