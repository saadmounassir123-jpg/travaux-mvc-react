import { useState } from 'react'
import { Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'

// Données mockées de la réservation à gérer
const initialR = {
  id: 2, client_nom: 'Fatima Zahra', client_tel: '0612345678',
  metier: 'Électricien', tarif_journalier: 550,
  nombre_ouvriers: 1, nb_affectes: 0, montant: 1650, paye: false,
  statut: 'en_attente', date_debut: '2026-11-20', date_fin: '2026-11-22',
  adresse: '12 rue Mohammed V, Casablanca',
  description: 'Installation de prises électriques dans la cuisine.',
}

// Ouvriers disponibles à affecter
const mockDispo = [{ id: 3, nom: 'Youssef Idrissi' }, { id: 7, nom: 'Omar Tahiri' }]
const mockMissions = [
  { date_mission: '2026-11-20', ouvrier: 'Hassan Benali', statut: 'planifiee', remplace: false },
]

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function ReservationDetail({ user, setUser }) {
  const [r, setR] = useState(initialR)

  // Gère les actions admin (accepter, refuser, annuler, payée, impayée)
  function handleAction(action) {
    if (action === 'payee') { setR({ ...r, paye: true }); return }
    if (action === 'impayee') { setR({ ...r, paye: false }); return }
    const next = { accepter: 'acceptee', refuser: 'refusee', annuler: 'annulee' }
    setR({ ...r, statut: next[action] ?? r.statut })
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Réservation #{r.id} <Badge statut={r.statut} /></h1>

          <div className="card">
            <div className="grid2">
              <div>
                <p><b>Client :</b> {r.client_nom} ({r.client_tel})</p>
                <p><b>Métier :</b> {r.metier} – {money(r.tarif_journalier)}/jour</p>
                <p><b>Ouvriers demandés :</b> {r.nombre_ouvriers} (affectés : {r.nb_affectes})</p>
              </div>
              <div>
                <p><b>Période :</b> {dateFr(r.date_debut)} → {dateFr(r.date_fin)}</p>
                <p><b>Adresse :</b> {r.adresse}</p>
                <p><b>Montant :</b> {money(r.montant)} {r.paye ? <span className="badge paye">payée</span> : <span className="badge a_payer">non payée</span>}</p>
              </div>
            </div>
            {r.description && <p><b>Description :</b><br />{r.description}</p>}

            {/* Boutons d'action selon le statut courant */}
            <div className="actions">
              {r.statut === 'en_attente' && (
                <>
                  <button className="btn small green" onClick={() => handleAction('accepter')}>Accepter</button>
                  <button className="btn small red" onClick={() => { if (window.confirm('Refuser cette réservation ?')) handleAction('refuser') }}>Refuser</button>
                </>
              )}
              {['acceptee', 'affectee'].includes(r.statut) && (
                <button className="btn small red" onClick={() => { if (window.confirm('Annuler cette réservation ?')) handleAction('annuler') }}>Annuler</button>
              )}
              {!r.paye && !['refusee', 'annulee'].includes(r.statut) && (
                <button className="btn small" onClick={() => handleAction('payee')}>Marquer comme payée</button>
              )}
              {r.paye && (
                <button className="btn small gray" onClick={() => handleAction('impayee')}>Retirer le paiement</button>
              )}
            </div>
          </div>

          {/* Section affectation ouvrier */}
          {['acceptee', 'affectee'].includes(r.statut) && r.nb_affectes < r.nombre_ouvriers && (
            <div className="card">
              <h2>Affecter un ouvrier</h2>
              {mockDispo.length === 0 ? (
                <p className="flash err">Aucun ouvrier de ce métier n'est libre sur toute la période.</p>
              ) : (
                <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap' }}>
                  <select style={{ maxWidth: '300px' }}>
                    {mockDispo.map(w => <option key={w.id} value={w.id}>{w.nom}</option>)}
                  </select>
                  <button className="btn">Affecter</button>
                </div>
              )}
            </div>
          )}

          {/* Tableau des missions */}
          {mockMissions.length > 0 && (
            <div className="card table-wrap">
              <h2>Missions</h2>
              <table>
                <thead><tr><th>Date</th><th>Ouvrier</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                  {mockMissions.map((m, i) => (
                    <tr key={i}>
                      <td>{dateFr(m.date_mission)}</td><td>{m.ouvrier}</td>
                      <td><Badge statut={m.statut} /></td>
                      <td>{m.remplace ? 'Remplacement' : ''}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          <p><Link to="/admin/reservations">← Retour</Link></p>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default ReservationDetail
