// Correspondance statut → libellé français
const labels = {
  en_attente: 'En attente',
  acceptee: 'Acceptée',
  affectee: 'Ouvrier affecté',
  en_cours: 'En cours',
  terminee: 'Terminée',
  refusee: 'Refusée',
  annulee: 'Annulée',
  validee: 'Validée',
  planifiee: 'Planifiée',
  a_remplacer: 'À remplacer',
  a_payer: 'À payer',
  paye: 'Payé',
  actif: 'Actif',
  inactif: 'Inactif',
  suspendu: 'Suspendu',
}

// Composant Badge – affiche un statut avec sa couleur CSS
function Badge({ statut }) {
  return (
    <span className={`badge ${statut}`}>
      {labels[statut] ?? statut}
    </span>
  )
}

export default Badge
