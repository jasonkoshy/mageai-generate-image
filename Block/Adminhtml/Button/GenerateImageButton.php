<?php

namespace MageAI\GenerateImage\Block\Adminhtml\Button;

use Magento\Backend\Block\Widget\Context;

class GenerateImageButton extends \Magento\Backend\Block\Template
{
    private const PROCESS_URL_PATH = 'mageai_generateimage/image/process';

    /**
     * @param Context $context
     * @param array $data
     */
    public function __construct(
        private readonly Context $context,
        private readonly array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Get button Html
     *
     * @return string
     */
    public function getButtonHtml(): string
    {
        $productId = (int)$this->context->getRequest()->getParam('id');
        $url = $this->getProcessUrl($productId);

        return sprintf(
            '<button type="button" class="action-primary" onclick="setLocation(\'%s\')"><span>%s</span></button>',
            $url,
            __('✨ Generate Image with Gemini')
        );
    }

    /**
     * Get execute url
     *
     * @param int $id
     * @return string
     */
    public function getProcessUrl(int $id): string
    {
        return $this->getUrl(self::PROCESS_URL_PATH, ['product_id' => $id]);
    }
}
