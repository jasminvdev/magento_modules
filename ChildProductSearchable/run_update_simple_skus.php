<?php
use Magento\Framework\App\Bootstrap;

require __DIR__ . '/app/bootstrap.php';

try {
    $params = $_SERVER;
    $bootstrap = Bootstrap::create(BP, $params);
    $objectManager = $bootstrap->getObjectManager();
    $state = $objectManager->get(\Magento\Framework\App\State::class);

    try {
        $state->setAreaCode('crontab');
    } catch (\Magento\Framework\Exception\LocalizedException $e) {
        // Area code might already be set
    }

    // ✅ Call the existing cron class directly
    $cron = $objectManager->create(\InvigorateSystems\CategorySettings\Cron\UpdateSimpleSkus::class);
    $cron->execute();

    echo "✅ UpdateSimpleSkus cron executed successfully.\n";
} catch (\Throwable $e) {
    echo "❌ Error executing cron: " . $e->getMessage() . "\n";
}
