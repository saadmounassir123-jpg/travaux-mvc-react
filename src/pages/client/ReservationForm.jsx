import { useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'

// Liste des métiers disponibles
const trades = [
  { id: 1, nom: 'Jardinier', tarif_journalier: 350 },
  { id: 2, nom: 'Plombier', tarif_journalier: 500 },
  { id: 3, nom: 'Électricien', tarif_journalier: 550 },
  { id: 4, nom: 'Peintre', tarif_journalier: 400 },
  { id: 5, nom: 'Agent de sécurité', tarif_journalier: 300 },
]

function ReservationForm({ user, setUser }) {
  const { tradeId } = useParams() // ID du métier pré-sélectionné (optionnel)
  const navigate = useNavigate()
  const today = new Date().toISOString().split('T')[0]

  const [form, setForm] = useState({
    trade_id: tradeId ?? '',
    nombre_ouvriers: 1,
    date_debut: '',
    date_fin: '',
    adresse: '',
    description: '',
  })

  function handleChange(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
  }

  function handleSubmit(e) {
    e.preventDefault()
    // Simulation d'envoi : redirection vers le dashboard
    navigate('/client/dashboard')
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <div className="reservation-layout">
            {/* Formulaire principal */}
            <div className="card">
              <h1>Nouvelle réservation</h1>
              <form onSubmit={handleSubmit}>
                <div className="grid2">
                  <div className="row">
                    <label>Métier</label>
                    <select name="trade_id" value={form.trade_id} onChange={handleChange} required>
                      <option value="">-- Choisir un métier --</option>
                      {trades.map(t => (
                        <option key={t.id} value={t.id}>{t.nom} – {t.tarif_journalier},00 DH/jour</option>
                      ))}
                    </select>
                  </div>
                  <div className="row">
                    <label>Nombre d'ouvriers</label>
                    <input type="number" name="nombre_ouvriers" min={1} max={20} value={form.nombre_ouvriers} onChange={handleChange} required />
                  </div>
                  <div className="row">
                    <label>Date de début</label>
                    <input type="date" name="date_debut" min={today} value={form.date_debut} onChange={handleChange} required />
                  </div>
                  <div className="row">
                    <label>Date de fin</label>
                    <input type="date" name="date_fin" min={today} value={form.date_fin} onChange={handleChange} required />
                  </div>
                </div>
                <div className="row">
                  <label>Adresse du lieu de travail</label>
                  <input type="text" name="adresse" value={form.adresse} onChange={handleChange} required placeholder="Ex : 12 rue Mohammed V, Casablanca" />
                </div>
                <div className="row">
                  <label>Description du travail</label>
                  <textarea name="description" value={form.description} onChange={handleChange} placeholder="Décrivez le travail à réaliser..." />
                </div>
                <p className="muted" style={{ marginBottom: '16px' }}>💡 Prix = tarif journalier × nombre de jours × nombre d'ouvriers. Le paiement se fait en dehors du site.</p>
                <button className="btn accent" type="submit">Envoyer la réservation →</button>
              </form>
            </div>

            {/* Panneau latéral informatif */}
            <div className="reservation-side">
              <img src="/img/default.svg" alt="Réservation d'ouvrier" loading="lazy" />
              <h3>Réservation simple et rapide</h3>
              <div className="reservation-tip">
                📅 Confirmation sous <strong>24h</strong><br /><br />
                🔄 Remplacement garanti en cas d'absence<br /><br />
                💰 Tarif clair, sans frais cachés<br /><br />
                🛡️ Ouvriers vérifiés et assurés
              </div>
            </div>
          </div>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default ReservationForm
