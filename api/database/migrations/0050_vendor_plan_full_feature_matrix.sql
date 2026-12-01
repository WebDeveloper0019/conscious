INSERT INTO `vendor_plan_features`
  (`id`,`code`,`name`,`description`,`value_type`,`unit`,`sort_order`,`is_active`,`created_at`)
VALUES
  ('b1000000-0000-4000-8000-000000000001','event_stall_access','Event stall access','Event discount, usage limit and booth access included with the plan.','text',NULL,30,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000002','creator_shop_collaborations','Creator shop collaborations','Creator directory access and curated creator matching included with the plan.','text',NULL,40,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000003','featured_placement','Featured placement','Marketplace featured placement and homepage visibility included with the plan.','text',NULL,50,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000004','manager_ai_assistant','Manager & AI assistant','AI tools, strategy calls and dedicated account support included with the plan.','text',NULL,60,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000005','product_photoshoot','Product photoshoot','Product photography, styling and campaign production included with the plan.','text',NULL,70,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000006','dedicated_brand_page','Dedicated brand page','Brand profile, story, video and testimonial support included with the plan.','text',NULL,80,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000007','training_skill_development','Training & skill development','Training programmes, workshops, certificates and mentoring included with the plan.','text',NULL,90,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000008','global_exposure','Global exposure','Domestic and international showcase or export support included with the plan.','text',NULL,100,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000009','marketing_social_promotion','Marketing & social promotion','Influencer, social, email, WhatsApp, newsletter and magazine promotion included with the plan.','text',NULL,110,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000010','b2b_seasonal_gifting_priority','B2B & seasonal gifting priority','B2B catalogue and seasonal gifting priority included with the plan.','text',NULL,120,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000011','conscious_store_smart_vending','Conscious Store & smart vending placement','Eligibility and placement priority for physical stores and smart vending.','text',NULL,130,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000012','analytics_dashboard','Analytics dashboard','Sales, customer insight and business intelligence reporting included with the plan.','text',NULL,140,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000013','settlement_cycle','Settlement cycle','Standard payout settlement timeline and priority included with the plan.','text',NULL,150,1,UTC_TIMESTAMP()),
  ('b1000000-0000-4000-8000-000000000014','customer_support','Customer support','Email, priority and WhatsApp support included with the plan.','text',NULL,160,1,UTC_TIMESTAMP())
ON DUPLICATE KEY UPDATE
  `name`=VALUES(`name`),`description`=VALUES(`description`),`value_type`=VALUES(`value_type`),
  `unit`=VALUES(`unit`),`sort_order`=VALUES(`sort_order`),`is_active`=VALUES(`is_active`),`updated_at`=UTC_TIMESTAMP();

INSERT INTO `vendor_plan_feature_values`
  (`plan_id`,`feature_id`,`value_json`,`created_by`,`updated_by`,`created_at`,`updated_at`)
SELECT p.id,f.id,JSON_QUOTE(seed.feature_value),NULL,NULL,UTC_TIMESTAMP(),UTC_TIMESTAMP()
FROM (
  SELECT 'aarambh' plan_code,'event_stall_access' feature_code,'Standard rate applies' feature_value UNION ALL
  SELECT 'udaan','event_stall_access','10% off every event, limited to 3 events' UNION ALL
  SELECT 'vistaar','event_stall_access','25% off every event, limited to 5 events' UNION ALL
  SELECT 'shikhar','event_stall_access','35% off every event + priority booth location throughout the year' UNION ALL
  SELECT 'aarambh','creator_shop_collaborations','Not included' UNION ALL
  SELECT 'udaan','creator_shop_collaborations','Self-serve directory + 1 curated nano-creator match' UNION ALL
  SELECT 'vistaar','creator_shop_collaborations','1 nano + 1 curated micro-creator match' UNION ALL
  SELECT 'shikhar','creator_shop_collaborations','3 curated micro-creators' UNION ALL
  SELECT 'aarambh','featured_placement','Not included' UNION ALL
  SELECT 'udaan','featured_placement','1 week/month' UNION ALL
  SELECT 'vistaar','featured_placement','Homepage rotation' UNION ALL
  SELECT 'shikhar','featured_placement','Always-on homepage' UNION ALL
  SELECT 'aarambh','manager_ai_assistant','Not included' UNION ALL
  SELECT 'udaan','manager_ai_assistant','Self-serve AI' UNION ALL
  SELECT 'vistaar','manager_ai_assistant','AI assistant + monthly strategy call' UNION ALL
  SELECT 'shikhar','manager_ai_assistant','Dedicated manager + monthly strategy call + AI suite' UNION ALL
  SELECT 'aarambh','product_photoshoot','Self-upload' UNION ALL
  SELECT 'udaan','product_photoshoot','Self-upload + DIY photo guide' UNION ALL
  SELECT 'vistaar','product_photoshoot','30 products: styled + lifestyle shoot + 1 reel' UNION ALL
  SELECT 'shikhar','product_photoshoot','2 seasonal and campaign shoots, up to 50 products each season' UNION ALL
  SELECT 'aarambh','dedicated_brand_page','Basic profile' UNION ALL
  SELECT 'udaan','dedicated_brand_page','Standard page' UNION ALL
  SELECT 'vistaar','dedicated_brand_page','Custom story section' UNION ALL
  SELECT 'shikhar','dedicated_brand_page','Enhanced page with video + testimonials' UNION ALL
  SELECT 'aarambh','training_skill_development','Not included' UNION ALL
  SELECT 'udaan','training_skill_development','Onboarding webinar' UNION ALL
  SELECT 'vistaar','training_skill_development','2 workshop series + certificate' UNION ALL
  SELECT 'shikhar','training_skill_development','3 workshop series + certificate + leadership mentoring' UNION ALL
  SELECT 'aarambh','global_exposure','Not included' UNION ALL
  SELECT 'udaan','global_exposure','Domestic exhibitions only' UNION ALL
  SELECT 'vistaar','global_exposure','1 international showcase/year at standard rates + export documentation support' UNION ALL
  SELECT 'shikhar','global_exposure','Priority global exhibition slots at 20% discount + export cohort' UNION ALL
  SELECT 'aarambh','marketing_social_promotion','Not included' UNION ALL
  SELECT 'udaan','marketing_social_promotion','1 Instagram collaboration + CI Magazine feature, limited to 50 copies' UNION ALL
  SELECT 'vistaar','marketing_social_promotion','1 influencer collaboration + email campaign + CI Magazine feature, limited to 150 copies' UNION ALL
  SELECT 'shikhar','marketing_social_promotion','2 influencer collaborations + email and WhatsApp campaign + newsletter + CI Magazine feature, limited to 300 copies' UNION ALL
  SELECT 'aarambh','b2b_seasonal_gifting_priority','Not included' UNION ALL
  SELECT 'udaan','b2b_seasonal_gifting_priority','Support catalogue listing' UNION ALL
  SELECT 'vistaar','b2b_seasonal_gifting_priority','Preferred vendor status' UNION ALL
  SELECT 'shikhar','b2b_seasonal_gifting_priority','Priority vendor for all deals' UNION ALL
  SELECT 'aarambh','conscious_store_smart_vending','Not eligible' UNION ALL
  SELECT 'udaan','conscious_store_smart_vending','Eligible, waitlist' UNION ALL
  SELECT 'vistaar','conscious_store_smart_vending','Eligible on priority' UNION ALL
  SELECT 'shikhar','conscious_store_smart_vending','Eligible with priority placement, subject to fit' UNION ALL
  SELECT 'aarambh','analytics_dashboard','Basic' UNION ALL
  SELECT 'udaan','analytics_dashboard','Standard' UNION ALL
  SELECT 'vistaar','analytics_dashboard','Advanced sales + customer insights/month' UNION ALL
  SELECT 'shikhar','analytics_dashboard','Full BI suite + custom reports' UNION ALL
  SELECT 'aarambh','settlement_cycle','21 days' UNION ALL
  SELECT 'udaan','settlement_cycle','15 days' UNION ALL
  SELECT 'vistaar','settlement_cycle','15 days' UNION ALL
  SELECT 'shikhar','settlement_cycle','15 days, priority payout' UNION ALL
  SELECT 'aarambh','customer_support','Standard email' UNION ALL
  SELECT 'udaan','customer_support','Priority email' UNION ALL
  SELECT 'vistaar','customer_support','Priority email' UNION ALL
  SELECT 'shikhar','customer_support','Priority email + WhatsApp chat'
) seed
JOIN `vendor_subscription_plans` p ON p.code=seed.plan_code
JOIN `vendor_plan_features` f ON f.code=seed.feature_code
ON DUPLICATE KEY UPDATE `value_json`=VALUES(`value_json`),`updated_at`=UTC_TIMESTAMP();
