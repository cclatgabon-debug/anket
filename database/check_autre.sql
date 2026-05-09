SELECT et.id, et.nom, COUNT(re.id) as nb_autre
FROM reponses_eleves re
JOIN campagne_etablissements ce ON re.campagne_etablissement_id=ce.id
JOIN etablissements et ON ce.etablissement_id=et.id
WHERE re.classe = 'autre'
GROUP BY et.id, et.nom
ORDER BY et.id DESC
LIMIT 30;
