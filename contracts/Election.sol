// SPDX-License-Identifier: MIT
pragma solidity ^0.8.0;

contract Election {
    address public admin;
    uint public candidateCount = 0;
    uint public currentElectionId = 1;
    bool public electionActive = true;

    struct Candidate {
        uint id;
        string position;
        string name1;
        string picture1;
        string department;
        string ballotNo;
        uint voteCount;
        bool active;
    }

    mapping(uint => Candidate) public candidates;
    // candidateId => position
    mapping(uint => string) public candidateToPosition;
    // electionId => address => position => voted (session-based voting)
    mapping(uint => mapping(address => mapping(string => bool))) public hasVotedInElection;
    // Legacy mapping for backward compatibility
    mapping(address => mapping(string => bool)) public hasVotedForPosition;

    event CandidateAdded(uint id, string position, string name1, string picture1, string department, string ballotNo);
    event CandidateUpdated(uint id, string position, string name1, string picture1, string department, string ballotNo);
    event Voted(address voter, uint candidateId, uint electionId);
    event ElectionStarted(uint electionId);
    event ElectionToggled(bool active);

    modifier onlyAdmin() {
        require(msg.sender == admin, "Only admin can perform this action");
        _;
    }



    constructor() {
        admin = msg.sender;
    }

    function addCandidate(
        string memory _position,
        string memory _name1,
        string memory _picture1,
        string memory _department,
        string memory _ballotNo
    ) public onlyAdmin {
        candidateCount++;
        candidates[candidateCount] = Candidate(
            candidateCount,
            _position,
            _name1,
            _picture1,
            _department,
            _ballotNo,
            0,
            true
        );
        candidateToPosition[candidateCount] = _position;
        emit CandidateAdded(candidateCount, _position, _name1, _picture1, _department, _ballotNo);
    }

    function vote(uint _candidateId, string memory _position) public {
        // Check if election is active
        require(electionActive, "Election is currently closed");
        
        // Validate candidate id
        require(_candidateId > 0 && _candidateId <= candidateCount, "Invalid candidate ID");

        // Load candidate storage and validate active state
        Candidate storage cand = candidates[_candidateId];
        require(cand.active, "Candidate is deactivated");

        // Verify the candidate is running for the specified position
        string memory candPosition = candidateToPosition[_candidateId];
        require(keccak256(bytes(candPosition)) == keccak256(bytes(_position)), 
            "Candidate is not running for the specified position");

        // Prevent double voting for the same position in current election session
        require(!hasVotedInElection[currentElectionId][msg.sender][_position], 
            "You have already voted for this position");

        // All checks passed — record the vote
        cand.voteCount++;
        hasVotedInElection[currentElectionId][msg.sender][_position] = true;
        // Update legacy mapping for backward compatibility
        hasVotedForPosition[msg.sender][_position] = true;
        
        emit Voted(msg.sender, _candidateId, currentElectionId);
    }

    function getCandidate(uint _id) 
        public 
        view 
        returns (Candidate memory) 
    {
        require(_id > 0 && _id <= candidateCount, "Invalid candidate ID");
        require(candidates[_id].active, "Candidate is deactivated");
        return candidates[_id];
    }

    function getVoteCount(uint _candidateId) 
        public 
        view 
        returns (uint) 
    {
        require(_candidateId > 0 && _candidateId <= candidateCount, "Invalid candidate ID");
        return candidates[_candidateId].voteCount;
    }

    function getCandidatesCount() 
        public 
        view 
        returns (uint) 
    {
        return candidateCount;
    }

    function updateCandidate(
        uint _id,
        string[] memory _params
    ) public onlyAdmin {
        require(_id > 0 && _id <= candidateCount, "Invalid candidate ID");
        require(candidates[_id].active, "Cannot update deactivated candidate");
        require(_params.length >= 5, "Insufficient parameters provided");
        
        // Update candidate data (preserve id, voteCount, and active status)
        candidates[_id].position = _params[0];
        candidates[_id].name1 = _params[1];
        candidates[_id].picture1 = _params[2];
        candidates[_id].department = _params[3];
        candidates[_id].ballotNo = _params[4];
        
        // Update position mapping
        candidateToPosition[_id] = _params[0];
        
        emit CandidateUpdated(
            _id,
            _params[0],  // position
            _params[1],  // name1
            _params[2],  // picture1
            _params[3],  // department
            _params[4]   // ballotNo
        );
    }

    // Batch update candidate positions (useful for fixing candidates added with wrong position)
    function batchUpdatePositions(uint[] memory _ids, string[] memory _positions) public onlyAdmin {
        require(_ids.length == _positions.length, "Array lengths must match");
        for (uint i = 0; i < _ids.length; i++) {
            uint id = _ids[i];
            string memory pos = _positions[i];
            require(id > 0 && id <= candidateCount, "Invalid candidate ID");
            candidates[id].position = pos;
            candidateToPosition[id] = pos;
        }
    }

    function deactivateCandidate(uint _id) public onlyAdmin {
        require(_id > 0 && _id <= candidateCount, "Invalid candidate ID");
        candidates[_id].active = false;
    }

    // Start a new election session (resets all voting records)
    function startNewElection() public onlyAdmin {
        currentElectionId++;
        electionActive = true;
        
        // Reset vote counts for all candidates
        for (uint i = 1; i <= candidateCount; i++) {
            if (candidates[i].active) {
                candidates[i].voteCount = 0;
            }
        }
        
        emit ElectionStarted(currentElectionId);
    }

    // Toggle election active status
    function toggleElection() public onlyAdmin {
        electionActive = !electionActive;
        emit ElectionToggled(electionActive);
    }

    // Set election active status
    function setElectionActive(bool _active) public onlyAdmin {
        electionActive = _active;
        emit ElectionToggled(electionActive);
    }

    // Check if user has voted for position in current election
    function hasVotedForPositionInCurrentElection(address _voter, string memory _position) 
        public 
        view 
        returns (bool) 
    {
        return hasVotedInElection[currentElectionId][_voter][_position];
    }

    // Get total votes cast in current election
    function getTotalVotes() public view returns (uint) {
        uint totalVotes = 0;
        for (uint i = 1; i <= candidateCount; i++) {
            if (candidates[i].active) {
                totalVotes += candidates[i].voteCount;
            }
        }
        return totalVotes;
    }

    // Get current election info
    function getCurrentElectionInfo() 
        public 
        view 
        returns (uint electionId, bool active, uint totalVotes) 
    {
        return (currentElectionId, electionActive, getTotalVotes());
    }
}