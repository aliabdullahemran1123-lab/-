// SPDX-License-Identifier: MIT
pragma solidity ^0.8.20;

contract CertificateAnchor {
    struct Certificate {
        bool exists;
        bytes32 fileHash;
        address issuer;
        uint256 anchoredAt;
    }

    mapping(bytes32 => Certificate) private certificates;

    event CertificateAnchored(
        string indexed certificateNumber,
        bytes32 fileHash,
        address indexed issuer
    );

    function anchorCertificate(string calldata certificateNumber, bytes32 fileHash) external {
        require(bytes(certificateNumber).length > 0, "Certificate number is required");

        bytes32 key = keccak256(bytes(certificateNumber));
        require(!certificates[key].exists, "Certificate already anchored");

        certificates[key] = Certificate({
            exists: true,
            fileHash: fileHash,
            issuer: msg.sender,
            anchoredAt: block.timestamp
        });

        emit CertificateAnchored(certificateNumber, fileHash, msg.sender);
    }

    function getCertificate(string calldata certificateNumber)
        external
        view
        returns (bool exists, bytes32 fileHash, address issuer, uint256 anchoredAt)
    {
        Certificate memory certificate = certificates[keccak256(bytes(certificateNumber))];
        return (
            certificate.exists,
            certificate.fileHash,
            certificate.issuer,
            certificate.anchoredAt
        );
    }
}
