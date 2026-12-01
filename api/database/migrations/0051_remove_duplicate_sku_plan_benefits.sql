UPDATE `vendor_subscription_plans`
SET `benefits_json`=JSON_REMOVE(`benefits_json`,'$[0]'),`updated_at`=UTC_TIMESTAMP()
WHERE `code` IN ('aarambh','udaan','vistaar','shikhar')
  AND LOWER(JSON_UNQUOTE(JSON_EXTRACT(`benefits_json`,'$[0]'))) IN (
    'up to 5 active skus','up to 40 active skus','up to 70 active skus','unlimited active skus',
    'up to 5 product listings','up to 40 product listings','up to 70 product listings','unlimited product listings'
  );
