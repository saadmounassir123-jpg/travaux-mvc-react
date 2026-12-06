import { useState } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'

const initialClients = [
  { id: 1, nom: 'Ali Benali', email: 'ali@test.com', telephone: '0612345678', created_at: '2026-10-15', statut: 'actif' },
  { id: 2, nom: 'Fatima Zahra', email: 'fatima@test.com', telephone: '0698765432', created_at: '2026-11-01', statut: 'actif' },
  { id: 3, nom: 'Karim Alaoui', email: 'karim@test.com', telephone: '0611223344', created_at: '2026-09-20', statut: 'suspendu' },
  { id: 4, nom: 'Sara Benhaddou', email: 'sara@test.com', telephone: '0633445566', created_at: '2026-11-10', statut: 'actif' },
]

function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function Clients({ user, setUser }) {
  const [clients, setClients] = useState(initialClients)

  // Bascule le statut entre actif et suspendu
  function toggleStatus(id, currentStatus) {
    const newStatus = currentStatus === 'actif' ? 'suspendu' : 'actif'
    const label = currentStatus === 'actif' ? 'Suspendre' : 'Réactiver'
    if (window.confirm(`${label} ce client ?`)) {
      setClients(clients.map(c => c.id === id ? { ...c, statut: newStatus } : c))
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Clients</h1>
          <div className="card table-wrap">
            <table>
              <thead>
                <tr><th>Nom</th><th>Email</th><th>Téléphone</th><th>Inscrit le</th><th>Statut</th><th>Actions</th></tr>
              </thead>
              <tbody>
                {clients.map(c => (
                  <tr key={c.id}>
                    <td>{c.nom}</td><td>{c.email}</td><td>{c.telephone}</td>
                    <td>{dateFr(c.created_at)}</td>
                    <td><Badge statut={c.statut} /></td>
                    <td>
                      <div className="actions">
                        {c.statut === 'actif'
                          ? <button className="btn small red" onClick={() => toggleStatus(c.id, c.statut)}>Suspendre</button>
                          : <button className="btn small green" onClick={() => toggleStatus(c.id, c.statut)}>Réactiver</button>
                        }
                      </div>
                    </td>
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

export default Clients
