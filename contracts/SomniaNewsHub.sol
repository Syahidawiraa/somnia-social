// SPDX-License-Identifier: MIT
pragma solidity ^0.8.0;

enum ConsensusType { Majority, Threshold }
enum ResponseStatus { None, Pending, Success, Failed, TimedOut }

struct Response {
    address validator;
    bytes result;
    ResponseStatus status;
    uint256 receipt;
    uint256 timestamp;
    uint256 executionCost;
}

struct Request {
    uint256 id;
    address requester;
    address callbackAddress;
    bytes4 callbackSelector;
    address[] subcommittee;
    Response[] responses;
    uint256 responseCount;
    uint256 failureCount;
    uint256 threshold;
    uint256 createdAt;
    uint256 deadline;
    ResponseStatus status;
    ConsensusType consensusType;
    uint256 remainingBudget;
    uint256 perAgentBudget;
}

interface IAgentRequester {
    function createRequest(
        uint256 agentId,
        address callbackAddress,
        bytes4 callbackSelector,
        bytes calldata payload
    ) external payable returns (uint256 requestId);

    function getRequestDeposit() external view returns (uint256);
}

// Interfaces for the Specific Agents
interface IJsonApiAgent {
    function fetchString(string memory url, string memory selector) external returns (string memory);
}

interface ILLMInferenceAgent {
    function inferString(string memory prompt, string memory system, bool chainOfThought, string[] memory allowedValues) external returns (string memory);
}

contract SomniaNewsHub {
    IAgentRequester public platform;

    // Agent IDs
    uint256 constant JSON_AGENT_ID = 13174292974160097713;
    uint256 constant LLM_AGENT_ID = 12847293847561029384;

    uint256 constant SUBCOMMITTEE_SIZE = 3;
    uint256 constant COST_JSON = 30000000000000000; // 0.03 STT
    uint256 constant COST_LLM = 70000000000000000;  // 0.07 STT

    // State Variables for Web UI
    string public latestPriceData;
    string public latestAIGeneratedText;

    // Track pending requests
    mapping(uint256 => address) public requestSenders;

    // Events
    event PriceRequested(uint256 indexed requestId, address requester);
    event PriceReceived(uint256 indexed requestId, ResponseStatus status, string priceData);

    event AIRequested(uint256 indexed requestId, address requester);
    event AIReceived(uint256 indexed requestId, ResponseStatus status, string response);

    constructor() {
        // Testnet AgentRequester
        platform = IAgentRequester(0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776);
    }

    // 1. Fetch Crypto Price
    function requestBitcoinPrice() external payable returns (uint256 requestId) {
        bytes memory payload = abi.encodeWithSelector(
            IJsonApiAgent.fetchString.selector,
            "https://api.coingecko.com/api/v3/simple/price?ids=bitcoin&vs_currencies=usd",
            "bitcoin.usd"
        );

        uint256 reserve = platform.getRequestDeposit();
        uint256 reward = COST_JSON * SUBCOMMITTEE_SIZE;
        uint256 deposit = reserve + reward;
        
        require(msg.value >= deposit, "Insufficient deposit sent");

        requestId = platform.createRequest{value: msg.value}(
            JSON_AGENT_ID,
            address(this),
            this.handlePriceResponse.selector,
            payload
        );
        requestSenders[requestId] = msg.sender;
        emit PriceRequested(requestId, msg.sender);
    }

    function handlePriceResponse(
        uint256 requestId,
        Response[] memory responses,
        ResponseStatus status,
        Request memory /* details */
    ) external {
        require(msg.sender == address(platform), "Only platform");

        if (status == ResponseStatus.Success && responses.length > 0) {
            latestPriceData = abi.decode(responses[0].result, (string));
            emit PriceReceived(requestId, status, latestPriceData);
        } else {
            emit PriceReceived(requestId, status, "Error fetching price");
        }
    }

    // 2. Ask AI to Generate Headline
    function requestAIHeadline(string calldata topic) external payable returns (uint256 requestId) {
        string[] memory emptyAllowedValues = new string[](0);
        
        bytes memory payload = abi.encodeWithSelector(
            ILLMInferenceAgent.inferString.selector,
            string(abi.encodePacked("Write a catchy news headline about: ", topic)),
            "You are a professional news editor.",
            false,
            emptyAllowedValues
        );

        uint256 reserve = platform.getRequestDeposit();
        uint256 reward = COST_LLM * SUBCOMMITTEE_SIZE;
        uint256 deposit = reserve + reward;

        require(msg.value >= deposit, "Insufficient deposit sent");

        requestId = platform.createRequest{value: msg.value}(
            LLM_AGENT_ID,
            address(this),
            this.handleAIResponse.selector,
            payload
        );
        requestSenders[requestId] = msg.sender;
        emit AIRequested(requestId, msg.sender);
    }

    function handleAIResponse(
        uint256 requestId,
        Response[] memory responses,
        ResponseStatus status,
        Request memory /* details */
    ) external {
        require(msg.sender == address(platform), "Only platform");

        if (status == ResponseStatus.Success && responses.length > 0) {
            latestAIGeneratedText = abi.decode(responses[0].result, (string));
            emit AIReceived(requestId, status, latestAIGeneratedText);
        } else {
            emit AIReceived(requestId, status, "Error generating AI text");
        }
    }

    // Allow receiving rebates
    receive() external payable {}
}
