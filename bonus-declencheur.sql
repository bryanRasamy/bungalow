CREATE TRIGGER reservation_sans_chevauchement
BEFORE INSERT ON reservation
FOR EACH ROW
WHEN NEW.statut = 'CONFIRMEE'
    AND EXISTS (
        SELECT 1
        FROM reservation
        WHERE id_bungalow = NEW.id_bungalow
            AND statut = 'CONFIRMEE'
            AND arrivee < NEW.depart
            AND depart > NEW.arrivee
    )
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT');
END;
