import { Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'

// Données mockées de la réservation
const r = {
  id: 2, metier: 'Électricien', date_debut: '2026-11-20', date_fin: '2026-11-22',
  nombre_ouvriers: 1, montant: 1650, paye: false, statut: 'acceptee',
  adresse: '12 rue Mohammed V, Casablanca',
  description: 'Installation de prises électriques dans la cuisine.',
}

// Missions affectées à cette réservation
const mockMissions = [
  { date_mission: '2026-11-20', ouvrier: 'Hassan Benali', statut: 'planifiee', remplace: false },
  { date_mission: '2026-11-21', ouvrier: 'Hassan Benali', statut: 'planifiee', remplace: false },
  { date_mission: '2026-11-22', ouvrier: 'Hassan Benali', statut: 'planifiee', remplace: false },
]

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function ReservationShow({ user, setUser }) {
  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Réservation #{r.id} <Badge statut={r.statut} /></h1>

          <div className="card">
            <div className="grid2">
              <div>
                <p><b>Métier :</b> {r.metier}</p>
                <p><b>Nombre d'ouvriers :</b> {r.nombre_ouvriers}</p>
                <p><b>Période :</b> {dateFr(r.date_debut)} → {dateFr(r.date_fin)}</p>
              </div>
              <div>
                <p><b>Adresse :</b> {r.adresse}</p>
                <p><b>Montant :</b> {money(r.montant)} {r.paye ? <span className="badge actif">payée</span> : <span className="badge a_payer">non payée</span>}</p>
              </div>
            </div>
            {r.description && <p><b>Description :</b><br />{r.description}</p>}
            <div className="actions">
              {/* Le bouton Modifier n'apparaît que si la réservation est en attente */}
              {r.statut === 'en_attente' && <Link className="btn small" to={`/reservation/edit/${r.id}`}>Modifier</Link>}
            </div>
          </div>

          {/* Tableau des missions affectées */}
          {mockMissions.length > 0 && (
            <div className="card table-wrap">
              <h2>Ouvriers affectés</h2>
              <table>
                <thead>
                  <tr><th>Date</th><th>Ouvrier</th><th>Statut</th><th></th></tr>
                </thead>
                <tbody>
                  {mockMissions.map((m, i) => (
                    <tr key={i}>
                      <td>{dateFr(m.date_mission)}</td>
                      <td>{m.ouvrier}</td>
                      <td><Badge statut={m.statut} /></td>
                      <td>{m.remplace && <span className="badge a_remplacer">Ouvrier remplacé</span>}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          <p><Link to="/client/dashboard">← Retour à mes réservations</Link></p>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default ReservationShow
