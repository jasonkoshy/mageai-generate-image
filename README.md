# MageAI_GenerateImage Extension for Magento 2

## Description
The **MageAI_GenerateImage** module integrates Google Gemini AI capabilities into the Magento 2 Admin panel. It allows administrators to generate high-quality, AI-driven images based on text prompts and existing image data, streamlining the content creation process for products, categories, or CMS pages.

## Magento Version Compatibility
- Magento Open Source / Adobe Commerce 2.4.x
- PHP 8.2 or higher

## Features
- **AI Image Generation**: Leverages the `gemini-2.5-flash-image` model to create images from prompts.
- **Admin Integration**: Adds a "Generate Image" button in the admin interface for easy access.
- **Automated Storage**: Generated images are automatically saved to the Magento media folder (`pub/media/ai-generated/`).
- **Flexible Configuration**: Securely manage Gemini API keys via the Magento System Configuration.

## Installation

### Composer Installation (Recommended)
1. Open your terminal and navigate to the Magento root directory.
2. Add the repository (if applicable) and require the module:
```shell script
composer require mageai/module-generate-image
```

3. Enable the module and run the setup process:
```shell script
bin/magento module:enable MageAI_GenerateImage
   bin/magento setup:upgrade
   bin/magento setup:di:compile
   bin/magento setup:static-content:deploy -f
```


### Manual Installation
1. Download the extension source code.
2. Create the directory `app/code/MageAI/GenerateImage`.
3. Extract the files into this directory.
4. Run the standard Magento commands:
```shell script
bin/magento module:enable MageAI_GenerateImage
   bin/magento setup:upgrade
   bin/magento setup:di:compile
```


## Configuration
To configure the extension, log in to the Magento Admin and navigate to:
**Stores** > **Settings** > **Configuration** > **MageAI** > **AI Image Generator**

| Setting | Configuration Path | Description |
|---|---|---|
| **Enabled** | `magentomcpai/gimg_general/enable` | Enable or disable the AI generation feature. |
| **API Key** | `magentomcpai/gimg_general/api_key` | Enter your Google Gemini API Key. |

## Usage Instructions
1. Navigate to the admin section where the "Generate Image" button is implemented (e.g., Product Edit page).
2. Click the **Generate Image** button.
3. The module will process the request using the `GeminiImageGenerator` service.
4. Once generated, the image is saved to `pub/media/ai-generated/` and becomes available for use.

## Dependencies
This module requires the following packages (automatically installed via Composer):
- `google-gemini-php/client`: `^2.7`
- `genaker/agento-ai`: `^17.0`
- `symfony/http-client`: `^6.4`
- `nyholm/psr7`: `^1.8`
- `psr/http-client`: `^1.0`

## Technical Details
- **Service Class**: `MageAI\GenerateImage\Service\GeminiImageGenerator`
- **Controller**: `MageAI\GenerateImage\Controller\Adminhtml\Image\Process`
- **Storage Path**: `pub/media/ai-generated/`

## Uninstall Instructions
To completely remove the module:
1. Run the following command:
```shell script
bin/magento module:uninstall MageAI_GenerateImage
```

2. Manually remove the media files if no longer needed:
```shell script
rm -rf pub/media/ai-generated/
```


## License
This module is licensed under the [MIT License](LICENSE.txt).
