<?php

namespace MageAI\GenerateImage\Service;

use Gemini\Data\Blob;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\Filesystem\DirectoryList;
use Magento\Framework\Filesystem\Io\File;
use Gemini\Data\ImageConfig;
use Gemini\Data\GenerationConfig;
use Gemini\Responses\GenerativeModel\GenerateContentResponse;

class GeminiImageGenerator
{
    public const XML_PATH_ENABLED = 'magentomcpai/gimg_general/enable';
    public const XML_PATH_API_KEY = 'magentomcpai/gimg_general/api_key';
    private const IMAGE_MODEL = 'gemini-2.5-flash-image';
    private const STORAGE_SUBDIR = 'ai-generated/';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param DirectoryList $directoryList
     * @param File $fileIo
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly DirectoryList $directoryList,
        private readonly File $fileIo
    ) {
    }

    /**
     * Verify if module is Enabled from admin
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return (bool)$this->scopeConfig->getValue(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Get API Key from configuration
     *
     * @return string
     */
    public function getApiKey(): string
    {
        return (string)$this->scopeConfig->getValue(self::XML_PATH_API_KEY, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Generate an AI image and save it to pub/media/ai-generated/
     *
     * @param string $prompt
     * @param Blob $blob
     * @return string Relative path to the saved image
     * @throws \Exception
     */
    public function generateImage(string $prompt, Blob $blob): string
    {
        $response = $this->getGeminiResponse($prompt, $blob);
        $imageBase64 = $this->extractBase64FromResponse($response);
        $imageBinary = $this->decodeBase64($imageBase64);

        $fileName = 'gemini_' . time() . '.png';
        return $this->saveImageToDisk($fileName, $imageBinary);
    }

    /**
     * Call Gemini API to generate content
     *
     * @param string $prompt
     * @param Blob $blob
     * @return GenerateContentResponse
     */
    private function getGeminiResponse(string $prompt, Blob $blob): GenerateContentResponse
    {
        $client = \Gemini::client($this->getApiKey());
        $imageConfig = new ImageConfig(aspectRatio: '16:9');
        $generationConfig = new GenerationConfig(imageConfig: $imageConfig);

        return $client
            ->generativeModel(self::IMAGE_MODEL)
            ->withGenerationConfig($generationConfig)
            ->generateContent($prompt, $blob);
    }

    /**
     * Extract the base64 string from the Gemini response parts
     *
     * @param GenerateContentResponse $response
     * @return string
     * @throws \RuntimeException
     */
    private function extractBase64FromResponse(GenerateContentResponse $response): string
    {
        foreach ($response->parts() as $part) {
            if (isset($part->inlineData)) {
                return $part->inlineData->data;
            }
        }
        throw new \RuntimeException("Gemini did not return an image.");
    }

    /**
     * Save binary image data to the media directory
     *
     * @param string $fileName
     * @param string $imageBinary
     * @return string Relative path for storage
     * @throws \Magento\Framework\Exception\FileSystemException
     */
    private function saveImageToDisk(string $fileName, string $imageBinary): string
    {
        $mediaPath = $this->directoryList->getPath('media') . '/' . self::STORAGE_SUBDIR;
        $this->fileIo->checkAndCreateFolder($mediaPath);

        $fullPath = $mediaPath . $fileName;
        $this->fileIo->write($fullPath, $imageBinary, 0777);

        return self::STORAGE_SUBDIR . $fileName;
    }

    /**
     * Decode base64 data with validation
     *
     * @param string $data
     * @return string
     * @throws \InvalidArgumentException
     * @throws \RuntimeException
     */
    private function decodeBase64(string $data): string
    {
        if (!preg_match('/^[A-Za-z0-9+\/]+={0,2}$/', $data)) {
            throw new \InvalidArgumentException("Invalid Base64 string.");
        }

        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $decoded = base64_decode($data, true);
        if ($decoded === false) {
            throw new \RuntimeException("Failed to decode Base64 image data.");
        }
        return $decoded;
    }
}
