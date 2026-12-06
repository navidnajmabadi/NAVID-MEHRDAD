-- SIPAW 034: quick logs on Today. Water is logged with an amount in millilitres.
ALTER TABLE pet_daily_checks ADD COLUMN amount_ml SMALLINT UNSIGNED NULL DEFAULT NULL;
