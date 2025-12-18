<?php
namespace MageAI\GenerateImage\Setup\Patch\Data;

use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Catalog\Model\Product;

class AddAnimatedVideoAttribute implements DataPatchInterface
{
    /**
     * @var EavSetupFactory
     */
    private $eavSetupFactory;

    /**
     * @param EavSetupFactory $eavSetupFactory
     */
    public function __construct(
        EavSetupFactory $eavSetupFactory
    ) {
        $this->eavSetupFactory = $eavSetupFactory;
    }

    /**
     * Apply attribute
     *
     * @return $this|AddAnimatedVideoAttribute
     * @throws \Magento\Framework\Exception\LocalizedException
     * @throws \Magento\Framework\Validator\ValidateException
     */
    public function apply()
    {
        $eavSetup = $this->eavSetupFactory->create();

        /** Prevent duplicate creation */
        $attributeId = $eavSetup->getAttributeId(Product::ENTITY, 'animated_video');
        if ($attributeId) {
            return $this;
        }

        /** Add product attribute */
        $eavSetup->addAttribute(
            Product::ENTITY,
            'animated_video',
            [
                'type' => 'varchar',
                'label' => 'Animated Product Video',
                'input' => 'text',
                'required' => false,
                'visible' => true,
                'user_defined' => true,
                'global' => 1,
                'sort_order' => 200
            ]
        );

        return $this;
    }

    /**
     * Get Dependencies
     *
     * @return array|string[]
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * Get Aliases
     *
     * @return array|string[]
     */
    public function getAliases()
    {
        return [];
    }
}
