import { useState } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }

const initialTrades = [
  { id: 1, nom: 'Jardinier', tarif_journalier: 350 },
  { id: 2, nom: 'Plombier', tarif_journalier: 500 },
  { id: 3, nom: 'Électricien', tarif_journalier: 550 },
  { id: 4, nom: 'Peintre', tarif_journalier: 400 },
  { id: 5, nom: 'Agent de sécurité', tarif_journalier: 300 },
]

function Trades({ user, setUser }) {
  const [trades, setTrades] = useState(initialTrades)
  const [form, setForm] = useState({ id: 0, nom: '', tarif_journalier: '' })
  const [editing, setEditing] = useState(false)

  function handleChange(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
  }

  function handleSubmit(e) {
    e.preventDefault()
    if (editing) {
      // Met à jour le métier existant
      setTrades(trades.map(t => t.id === form.id ? { ...t, nom: form.nom, tarif_journalier: Number(form.tarif_journalier) } : t))
    } else {
      // Ajoute un nouveau métier
      setTrades([...trades, { id: Date.now(), nom: form.nom, tarif_journalier: Number(form.tarif_journalier) }])
    }
    setForm({ id: 0, nom: '', tarif_journalier: '' })
    setEditing(false)
  }

  function handleEdit(t) {
    setForm({ id: t.id, nom: t.nom, tarif_journalier: t.tarif_journalier })
    setEditing(true)
  }

  function handleDelete(id) {
    if (window.confirm('Supprimer ce métier ?')) {
      setTrades(trades.filter(t => t.id !== id))
    }
  }

  function handleCancel() {
    setEditing(false)
    setForm({ id: 0, nom: '', tarif_journalier: '' })
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Métiers et tarifs journaliers</h1>

          {/* Formulaire d'ajout / modification */}
          <div className="card">
            <h2>{editing ? 'Modifier le métier' : 'Ajouter un métier'}</h2>
            <form onSubmit={handleSubmit}>
              <div className="grid2">
                <div className="row"><label>Nom du métier</label><input type="text" name="nom" value={form.nom} onChange={handleChange} required /></div>
                <div className="row"><label>Tarif journalier (DH)</label><input type="number" step="0.01" min="1" name="tarif_journalier" value={form.tarif_journalier} onChange={handleChange} required /></div>
              </div>
              <button className="btn" type="submit">Enregistrer</button>
              {editing && <button className="btn gray" type="button" onClick={handleCancel} style={{ marginLeft: '10px' }}>Annuler</button>}
            </form>
          </div>

          {/* Tableau des métiers existants */}
          <div className="card table-wrap">
            <table>
              <thead><tr><th>Métier</th><th>Tarif / jour</th><th></th></tr></thead>
              <tbody>
                {trades.map(t => (
                  <tr key={t.id}>
                    <td>{t.nom}</td><td>{money(t.tarif_journalier)}</td>
                    <td className="actions">
                      <button className="btn small" onClick={() => handleEdit(t)}>Modifier</button>
                      <button className="btn small red" onClick={() => handleDelete(t.id)}>Supprimer</button>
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

export default Trades
