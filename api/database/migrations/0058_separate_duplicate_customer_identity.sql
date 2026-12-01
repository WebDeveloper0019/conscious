-- Keep the real vendor identity separate from the local demo customer that
-- previously reused the same email address.
UPDATE users
SET email='customer.demo11@conscious.test', updated_at=UTC_TIMESTAMP()
WHERE id='ab9c190b-9d05-4872-af8c-999e6981ce5f';
