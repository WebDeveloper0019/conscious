-- Serve lightweight photographic hero assets while preserving the existing
-- banner copy, order and identifiers.
UPDATE home_hero_banners
SET image_url = CASE id
  WHEN 'ec4e4abe-1cb1-4fd4-98a4-a3f07cf20301' THEN '/conscious/assets/images/hero-banners/ci-hero-crafted.jpg'
  WHEN 'ec4e4abe-1cb1-4fd4-98a4-a3f07cf20302' THEN '/conscious/assets/images/hero-banners/ci-hero-home.jpg'
  WHEN 'ec4e4abe-1cb1-4fd4-98a4-a3f07cf20303' THEN '/conscious/assets/images/hero-banners/ci-hero-textiles.jpg'
  WHEN 'ec4e4abe-1cb1-4fd4-98a4-a3f07cf20304' THEN '/conscious/assets/images/hero-banners/ci-hero-conscious-home.jpg'
  ELSE image_url
END
WHERE id IN (
  'ec4e4abe-1cb1-4fd4-98a4-a3f07cf20301',
  'ec4e4abe-1cb1-4fd4-98a4-a3f07cf20302',
  'ec4e4abe-1cb1-4fd4-98a4-a3f07cf20303',
  'ec4e4abe-1cb1-4fd4-98a4-a3f07cf20304'
);
