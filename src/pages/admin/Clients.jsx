import { useState, useEffect } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'
import { api } from '../../services/api'

function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function Clients({ user, setUser }) {
  const [clients, setClients] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  useEffect(() => {
    let active = true
    async function loadClients() {
      try {
        const res = await api.get('/clients')
        if (active) setClients(res.data.clients || [])
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadClients()
    return () => { active = false }
  }, [])

  async function toggleStatus(id, currentStatus) {
    const label = currentStatus === 'actif' ? 'Suspendre' : 'Réactiver'
    if (!window.confirm(`${label} ce client ?`)) return
    setError('')
    setSuccess('')
    try {
      const res = await api.put(`/clients/${id}/toggle-status`)
      const updated = res.data.client
      setClients(clients.map(c => c.id === id ? { ...c, statut: updated.statut } : c))
      setSuccess(res.message || 'Statut mis à jour.')
    } catch (err) {
      setError(err.message)
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Clients</h1>

          {error && <div className="flash err">{error}</div>}
          {success && <div className="flash ok">{success}</div>}

          <div className="card table-wrap">
            {loading ? (
              <p className="muted">Chargement des clients...</p>
            ) : clients.length === 0 ? (
              <p>Aucun client inscrit.</p>
            ) : (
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
            )}
          </div>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default Clients
