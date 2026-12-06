import { useState } from 'react'
import { Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'

const mockReservations = [
  { id: 1, client_nom: 'Ali Benali', metier: 'Plombier', date_debut: '2026-11-10', date_fin: '2026-11-12', nb_affectes: 2, nombre_ouvriers: 2, montant: 3000, paye: true, statut: 'terminee' },
  { id: 2, client_nom: 'Fatima Zahra', metier: 'Électricien', date_debut: '2026-11-20', date_fin: '2026-11-22', nb_affectes: 1, nombre_ouvriers: 1, montant: 1650, paye: false, statut: 'acceptee' },
  { id: 3, client_nom: 'Karim Alaoui', metier: 'Jardinier', date_debut: '2026-12-01', date_fin: '2026-12-01', nb_affectes: 0, nombre_ouvriers: 2, montant: 700, paye: false, statut: 'en_attente' },
  { id: 4, client_nom: 'Sara Benhaddou', metier: 'Peintre', date_debut: '2026-11-25', date_fin: '2026-11-27', nb_affectes: 0, nombre_ouvriers: 1, montant: 1200, paye: false, statut: 'en_attente' },
]

const statuts = ['en_attente','acceptee','affectee','en_cours','terminee','refusee','annulee']
const statusLabels = { en_attente: 'En attente', acceptee: 'Acceptée', affectee: 'Ouvrier affecté', en_cours: 'En cours', terminee: 'Terminée', refusee: 'Refusée', annulee: 'Annulée' }

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function Reservations({ user, setUser }) {
  const [filtre, setFiltre] = useState('')

  // Filtre les réservations selon le statut sélectionné
  const list = filtre ? mockReservations.filter(r => r.statut === filtre) : mockReservations

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Réservations</h1>

          {/* Filtre par statut */}
          <div className="card" style={{ display: 'flex', gap: '10px', alignItems: 'center' }}>
            <label style={{ margin: 0 }}>Statut :</label>
            <select style={{ maxWidth: '220px' }} value={filtre} onChange={e => setFiltre(e.target.value)}>
              <option value="">Tous</option>
              {statuts.map(s => <option key={s} value={s}>{statusLabels[s]}</option>)}
            </select>
          </div>

          <div className="card table-wrap">
            <table>
              <thead>
                <tr><th>N°</th><th>Client</th><th>Métier</th><th>Période</th><th>Ouvriers (affectés/demandés)</th><th>Montant</th><th>Statut</th><th></th></tr>
              </thead>
              <tbody>
                {list.map(r => (
                  <tr key={r.id}>
                    <td>#{r.id}</td><td>{r.client_nom}</td><td>{r.metier}</td>
                    <td>{dateFr(r.date_debut)} → {dateFr(r.date_fin)}</td>
                    <td>{r.nb_affectes}/{r.nombre_ouvriers}</td>
                    <td>{money(r.montant)} {r.paye && <span className="badge paye">payée</span>}</td>
                    <td><Badge statut={r.statut} /></td>
                    <td><Link className="btn small" to={`/admin/reservation/${r.id}`}>Gérer</Link></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default Reservations
