import { useState, useEffect } from 'react'
import { Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'
import { api } from '../../services/api'

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }

function Workers({ user, setUser }) {
  const [workers, setWorkers] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  useEffect(() => {
    let active = true
    async function loadWorkers() {
      try {
        const res = await api.get('/workers')
        if (active) setWorkers(res.data.workers || [])
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadWorkers()
    return () => { active = false }
  }, [])

  async function deleteWorker(id) {
    if (!window.confirm('Supprimer cet ouvrier ?')) return
    setError('')
    setSuccess('')
    try {
      const res = await api.del(`/workers/${id}`)
      setWorkers(workers.filter(w => w.id !== id))
      setSuccess(res.message || 'Ouvrier supprimé.')
    } catch (err) {
      setError(err.message)
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Ouvriers de la société</h1>
          <p><Link className="btn" to="/admin/worker_form">+ Ajouter un ouvrier</Link></p>

          {error && <div className="flash err">{error}</div>}
          {success && <div className="flash ok">{success}</div>}

          <div className="card table-wrap">
            {loading ? (
              <p className="muted">Chargement des ouvriers...</p>
            ) : workers.length === 0 ? (
              <p>Aucun ouvrier enregistré.</p>
            ) : (
              <table>
                <thead>
                  <tr><th>Nom</th><th>Métier</th><th>Email</th><th>Téléphone</th><th>Salaire mensuel</th><th>Statut</th><th></th></tr>
                </thead>
                <tbody>
                  {workers.map(w => (
                    <tr key={w.id}>
                      <td>{w.nom}</td><td>{w.metier}</td><td>{w.email}</td><td>{w.telephone}</td>
                      <td>{money(w.salaire_mensuel)}</td><td><Badge statut={w.statut} /></td>
                      <td className="actions">
                        <Link className="btn small" to={`/admin/worker_form/${w.id}`}>Modifier</Link>
                        <button className="btn small red" onClick={() => deleteWorker(w.id)}>Supprimer</button>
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

export default Workers
