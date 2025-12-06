<?php
namespace DASL;
/**
 * MyDocuSignHelper short summary.
 *
 * MyDocuSignHelper description.
 *
 * @version 1.0
 * @author deser
 */
class MyDocuSignHelper
{
    

/**
 * MyDocuSignHelper short summary.
 *
 * MyDocuSignHelper description.
 *
 * @version 1.0
 * @author deser
 */
class MyDocuSignHelper
{
    /**
     * Sends a signature request for a document using DocuSign API.
     *
     * @param string $accessToken DocuSign OAuth access token.
     * @param string $accountId DocuSign account ID.
     * @param string $signerEmail Email address of the signer.
     * @param string $signerName Name of the signer.
     * @param string $documentPath Path to the document file.
     * @return array Response from DocuSign API.
     */
    public function sendSignatureRequest($accessToken, $accountId, $signerEmail, $signerName, $documentPath)
    {
        $url = "https://demo.docusign.net/restapi/v2.1/accounts/$accountId/envelopes";

        $documentContent = file_get_contents($documentPath);
        $documentBase64 = base64_encode($documentContent);

        $envelopeDefinition = [
            "emailSubject" => "Please sign this document",
            "documents" => [
                [
                    "documentBase64" => $documentBase64,
                    "name" => basename($documentPath),
                    "fileExtension" => pathinfo($documentPath, PATHINFO_EXTENSION),
                    "documentId" => "1"
                ]
            ],
            "recipients" => [
                "signers" => [
                    [
                        "email" => $signerEmail,
                        "name" => $signerName,
                        "recipientId" => "1",
                        "routingOrder" => "1"
                    ]
                ]
            ],
            "status" => "sent"
        ];

        $headers = [
            "Authorization: Bearer $accessToken",
            "Content-Type: application/json"
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($envelopeDefinition));

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        return [
            "httpCode" => $httpCode,
            "response" => json_decode($response, true)
        ];
    }
}
}