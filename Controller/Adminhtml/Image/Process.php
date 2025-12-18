<?php
namespace MageAI\GenerateImage\Controller\Adminhtml\Image;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Catalog\Api\ProductRepositoryInterface;
use MageAI\GenerateImage\Service\GeminiImageGenerator;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Filesystem;
use Magento\Catalog\Model\Product\Gallery\Processor;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Store\Model\StoreManagerInterface;
use Gemini\Data\Blob;
use Gemini\Enums\MimeType;

class Process extends Action
{
    public const ADMIN_RESOURCE = 'MageAI_GenerateImage::animate';

    /**
     * @param Context $context
     * @param ProductRepositoryInterface $productRepository
     * @param GeminiImageGenerator $geminiImageService
     * @param File $fileDriver
     * @param Processor $imageProcessor
     * @param Filesystem $filesystem
     * @param DirectoryList $directoryList
     * @param ImageHelper $imageHelper
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        private readonly Context $context,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly GeminiImageGenerator $geminiImageService,
        private readonly File $fileDriver,
        private readonly Processor $imageProcessor,
        private readonly Filesystem $filesystem,
        private readonly DirectoryList $directoryList,
        private readonly ImageHelper $imageHelper,
        private readonly StoreManagerInterface $storeManager
    ) {
        parent::__construct($context);
    }

    /**
     * Based on productId generate matching image
     */
    public function execute()
    {
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $productId = $this->getRequest()->getParam('product_id');

        if (!$productId) {
            $this->messageManager->addErrorMessage(__('Missing product ID.'));
            return $resultRedirect->setPath('catalog/product/index');
        }

        try {
            $product = $this->productRepository->getById($productId);
            $imageBlob = $this->getImageBlob($product);

            if (!$imageBlob) {
                return $resultRedirect->setPath('catalog/product/edit', ['id' => $productId]);
            }

            $prompt = $this->ensureUtf8('Enhance this product image with natural background and snow flakes,
                                                                    and professional e-commerce style.');
            $generatedImagePath = $this->geminiImageService->generateImage($prompt, $imageBlob);

            if (!$generatedImagePath) {
                $this->messageManager->addErrorMessage(__('Gemini did not return an enhanced image.'));
                return $resultRedirect->setPath('catalog/product/edit', ['id' => $productId]);
            }

            $this->imageProcessor->addImage($product, $generatedImagePath, [], false, false);
            $this->productRepository->save($product);

            $this->messageManager->addSuccessMessage(__('Enhanced Image generated successfully.'));
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('Error: %1', $e->getMessage()));
        }

        return $resultRedirect->setPath('catalog/product/edit', ['id' => $productId]);
    }

    /**
     * Extracts image data and wraps it in a Gemini Blob object.
     *
     * @param \Magento\Catalog\Api\Data\ProductInterface $product
     * @return Blob|null
     */
    private function getImageBlob($product): ?Blob
    {
        $image = $product->getData('image');
        if (!$image || $image === 'no_selection') {
            $this->messageManager->addErrorMessage(__('Product does not have a base image.'));
            return null;
        }

        $imageUrl = $this->imageHelper->init($product, 'product_page_image_large')
            ->setImageFile($image)
            ->getUrl();

        $mediaBaseUrl = $this->storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);
        $mediaDir = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA)->getAbsolutePath();
        $cachedImagePath = str_replace($mediaBaseUrl, $mediaDir, $imageUrl);

        if (!$this->fileDriver->isExists($cachedImagePath)) {
            $this->messageManager->addErrorMessage(__('Product image file missing at: %1', $cachedImagePath));
            return null;
        }

        $imageBinary = $this->fileDriver->fileGetContents($cachedImagePath);
        return new Blob(
            mimeType: MimeType::IMAGE_JPEG,
            data: base64_encode($imageBinary)
        );
    }

    /**
     * Ensure string is valid UTF-8
     *
     * @param string $s
     * @return string
     */
    private function ensureUtf8(string $s): string
    {
        // Convert to UTF-8, ignoring invalid sequences
        return mb_convert_encoding($s, 'UTF-8', 'UTF-8');
    }
}
