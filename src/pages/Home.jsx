import { useState, useEffect, useRef } from 'react'
import { Link } from 'react-router-dom'
import Header from '../components/Header'
import Footer from '../components/Footer'
import { api } from '../services/api'

// Formate un nombre en "350,00 DH"
function money(n) {
  return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' DH'
}

// Retourne le chemin de l'image SVG selon le nom du métier
function tradeImage(nom) {
  const map = {
    'jardinier': '/img/jardinier.svg',
    'plombier': '/img/plombier.svg',
    'agent de sécurité': '/img/securite.svg',
    'électricien': '/img/electricien.svg',
    'peintre': '/img/peintre.svg',
  }
  return map[nom.toLowerCase().trim()] ?? '/img/default.svg'
}

// Compteur animé qui s'incrémente jusqu'à la valeur cible
function AnimatedCounter({ target }) {
  const [count, setCount] = useState(0)
  const ref = useRef(null)
  const animated = useRef(false)

  useEffect(() => {
    animated.current = false
    const observer = new IntersectionObserver(([entry]) => {
      if (entry.isIntersecting && !animated.current) {
        animated.current = true
        const duration = 1200
        const start = performance.now()
        function update(now) {
          const elapsed = now - start
          const progress = Math.min(elapsed / duration, 1)
          const ease = 1 - Math.pow(1 - progress, 3)
          setCount(Math.round(target * ease))
          if (progress < 1) requestAnimationFrame(update)
        }
        requestAnimationFrame(update)
      }
    }, { threshold: 0.3 })
    if (ref.current) observer.observe(ref.current)
    return () => observer.disconnect()
  }, [target])

  return <div className="number-val" ref={ref}>{count}</div>
}

// Un item de la FAQ avec accordéon
function FaqItem({ question, answer }) {
  const [open, setOpen] = useState(false)
  return (
    <div className={`faq-item${open ? ' open' : ''}`}>
      <button className="faq-q" aria-expanded={open} onClick={() => setOpen(!open)}>
        {question}
        <span className="faq-arrow">+</span>
      </button>
      <div className="faq-a">{answer}</div>
    </div>
  )
}

// Hook : révèle les éléments au scroll via IntersectionObserver
function useReveal(deps) {
  useEffect(() => {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(el => {
        if (el.isIntersecting) {
          el.target.classList.add('visible')
          observer.unobserve(el.target)
        }
      })
    }, { threshold: 0.12 })
    document.querySelectorAll('.reveal,.step,.trade-card,.why-card').forEach(el => observer.observe(el))
    return () => observer.disconnect()
  }, deps)
}

function Home({ user, setUser }) {
  const [trades, setTrades] = useState([])
  const [stats, setStats] = useState({ reservations: 0, ouvriers: 0, metiers: 0, satisfaction: 98 })
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true
    async function loadHome() {
      try {
        const res = await api.get('/home')
        if (active && res?.data) {
          setTrades(res.data.trades || [])
          if (res.data.stats) setStats(res.data.stats)
        }
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadHome()
    return () => { active = false }
  }, [])

  useReveal([trades]) // Active les animations au scroll dès que les cartes sont rendues

  const faqs = [
    { question: 'Comment se passe la réservation ?', answer: "Créez votre compte client gratuitement, choisissez le métier dont vous avez besoin, indiquez vos dates et votre adresse. Notre équipe valide votre demande et affecte un ouvrier disponible sous 24 heures." },
    { question: "Que se passe-t-il si l'ouvrier est absent ?", answer: "Nous garantissons le remplacement de tout ouvrier absent. Notre équipe prend en charge la gestion des absences et vous envoie un remplaçant qualifié dans les meilleurs délais, sans frais supplémentaires." },
    { question: 'Comment est calculé le tarif ?', answer: "Le tarif est calculé simplement : tarif journalier du métier × nombre de jours × nombre d'ouvriers. Le montant total est affiché avant validation. Aucune surprise ni frais cachés." },
    { question: 'Les ouvriers sont-ils des freelances ou des salariés ?', answer: "Tous nos ouvriers sont employés directement par LocaOuvriers. Ils bénéficient d'un contrat de travail, d'une assurance et d'une formation régulière. Vous travaillez avec des professionnels stables et fiables." },
    { question: 'Peut-on réserver plusieurs ouvriers à la fois ?', answer: "Oui, lors de votre réservation vous pouvez indiquer le nombre d'ouvriers souhaité (jusqu'à 20). Notre équipe s'occupe de l'affectation de tous les professionnels nécessaires à votre chantier." },
  ]

  return (
    <>
      <Header user={user} setUser={setUser} />

      {/* ===== HERO (pleine largeur) ===== */}
      <div className="wrap" style={{ position: 'relative' }}>
        <div className="hero">
          <div className="hero-grid-bg" />

          <div className="hero-content">
            <div className="hero-badge">
              &nbsp;&nbsp;&nbsp;&nbsp;🏆 &nbsp;N°1 de la location d'ouvriers au Maroc
            </div>
            <h1>Des ouvriers qualifiés,<br /><em>quand vous en avez besoin</em></h1>
            <p>Jardinier, plombier, électricien, peintre, agent de sécurité… Réservez l'ouvrier dont vous avez besoin en quelques clics. <strong style={{ color: 'rgba(255,255,255,.85)' }}>Intervention garantie ou remboursement.</strong></p>
            <div className="hero-cta">
              {!user && (
                <>
                  <Link className="btn accent" to="/auth/register">🚀 Créer un compte gratuit</Link>
                  <Link className="btn outline" to="/auth/login">Se connecter →</Link>
                </>
              )}
              {user?.role === 'client' && (
                <>
                  <Link className="btn accent" to="/reservation/create">🔨 Faire une réservation</Link>
                  <Link className="btn outline" to="/client/dashboard">Mes réservations →</Link>
                </>
              )}
              {user && user.role !== 'client' && (
                <Link className="btn accent" to={user.role === 'admin' ? '/admin/dashboard' : '/worker/planning'}>Mon espace →</Link>
              )}
            </div>
          </div>

          <div className="hero-image">
            <img src="/img/hero.svg" alt="Équipe d'ouvriers qualifiés" loading="eager" />
          </div>

          <div className="hero-float f1">
            <span className="fl-icon">✅</span>
            <div className="fl-text"><strong>Remplacement garanti</strong><span>En cas d'absence</span></div>
          </div>
          <div className="hero-float f2">
            <span className="fl-icon">⚡</span>
            <div className="fl-text"><strong>Réservation rapide</strong><span>En moins de 2 minutes</span></div>
          </div>
          <div className="hero-float f3">
            <span className="fl-icon">🛡️</span>
            <div className="fl-text"><strong>Ouvriers vérifiés</strong><span>Employés par nous</span></div>
          </div>

          <div className="scroll-indicator">
            <div className="scroll-dot" />
            <span>Défiler</span>
          </div>
        </div>

        {/* ===== COMMENT ÇA MARCHE ===== */}
        <div className="section">
          <div className="section-title reveal">
            <span className="overline">Simple &amp; Rapide</span>
            <h2>Comment ça marche ?</h2>
            <p>Réservez un ouvrier en 4 étapes simples, sans engagement, sans surprise.</p>
          </div>
          <div className="steps-wrap">
            <div className="steps">
              {[
                { num: 1, icon: '📋', title: 'Choisissez le métier', text: 'Sélectionnez parmi nos corps de métiers selon votre besoin du moment.' },
                { num: 2, icon: '📅', title: 'Réservez en ligne', text: "Indiquez vos dates, votre adresse et le nombre d'ouvriers souhaité." },
                { num: 3, icon: '✅', title: 'Confirmation rapide', text: 'Nous validons votre demande et affectons un ouvrier disponible sous 24h.' },
                { num: 4, icon: '🔨', title: "L'ouvrier intervient", text: "Il se présente à l'heure, équipé et prêt à travailler. Vous gérez en toute sérénité." },
              ].map(s => (
                <div className="step" key={s.num}>
                  <div className="step-num">{s.num}</div>
                  <span className="step-icon">{s.icon}</span>
                  <h3>{s.title}</h3>
                  <p>{s.text}</p>
                </div>
              ))}
            </div>
          </div>
        </div>

        {/* ===== AUTOCOLLANTS (STICKERS) ===== */}
        <div className="stickers-section">
          <div className="section-title reveal">
            <span className="overline">Nos engagements</span>
            <h2>Pourquoi choisir LocaOuvriers ?</h2>
            <p>Des engagements clairs, une équipe dédiée, un service sans mauvaise surprise.</p>
          </div>
          <div className="stickers-grid">
            {[
              { icon: '📆', text: 'Location à la journée' },
              { icon: '🏢', text: <span>Ouvriers employés<br />par notre société</span> },
              { icon: '🔄', text: <span>Remplacement garanti<br />en cas d'absence</span> },
              { icon: '💰', text: <span>Tarif clair<br />par jour</span> },
              { icon: '📱', text: <span>Réservation<br />en ligne</span> },
            ].map((s, i) => (
              <div className="sticker reveal" key={i}>
                <span className="sticker-icon">{s.icon}</span>
                {s.text}
              </div>
            ))}
          </div>
        </div>

        {/* ===== CARTES DES MÉTIERS ===== */}
        <div className="section alt" style={{ borderRadius: '20px', padding: '80px 0', margin: '0 0 80px' }}>
          <div className="section-title reveal">
            <span className="overline">Nos corps de métiers</span>
            <h2>Choisissez votre ouvrier</h2>
            <p>Des professionnels qualifiés dans chaque domaine, disponibles à la journée selon vos besoins.</p>
          </div>
          <div className="wrap">
            {error && <div className="flash err">{error}</div>}
            {loading ? (
              <p className="muted text-center">Chargement des métiers...</p>
            ) : (
              <div className="trade-cards">
                {trades.map(t => (
                  <div className="trade-card visible" key={t.id}>
                    <div className="trade-card-img">
                      <img src={tradeImage(t.nom)} alt={t.nom} loading="lazy" />
                    </div>
                    <div className="trade-card-body">
                      <h3>{t.nom}</h3>
                      <div className="trade-card-price">{money(t.tarif_journalier)} <small>/ jour</small></div>
                      <p className="trade-card-workers">{t.workers} ouvrier(s) disponible(s)</p>
                      {user?.role === 'client' && (
                        <Link className="btn small accent" to={`/reservation/create/${t.id}`}>Réserver →</Link>
                      )}
                      {!user && (
                        <Link className="btn small" to="/auth/login">Se connecter pour réserver</Link>
                      )}
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>

        {/* ===== POURQUOI NOUS CHOISIR ===== */}
        <div className="section">
          <div className="section-title reveal">
            <span className="overline">Nos avantages</span>
            <h2>Ce qui nous différencie</h2>
            <p>LocaOuvriers, c'est une équipe de professionnels salariés, pas des free-lances. Fiabilité garantie.</p>
          </div>
          <div className="why-grid">
            {[
              { icon: '🏆', title: 'Ouvriers salariés', text: 'Tous nos ouvriers sont employés directement par notre société. Contrats, assurances, formations — tout est géré par nous.' },
              { icon: '🔄', title: 'Remplacement garanti', text: "En cas d'absence imprévue, nous garantissons le remplacement de l'ouvrier dans les plus brefs délais, sans surcoût." },
              { icon: '💡', title: 'Tarification transparente', text: "Un tarif clair à la journée, sans frais cachés. Vous savez exactement combien vous allez payer avant de confirmer." },
              { icon: '⚡', title: 'Disponibilité rapide', text: "Réservation en ligne 24h/24, confirmation sous 24h. Nos ouvriers interviennent dès le lendemain si nécessaire." },
              { icon: '📍', title: 'Partout au Maroc', text: 'Nous intervenons dans toutes les grandes villes du Maroc. Indiquez votre adresse, nous envoyons le bon ouvrier.' },
              { icon: '🛡️', title: 'Sécurité & Fiabilité', text: 'Chaque ouvrier est vérifié, formé et assuré. Vous recevez un professionnel de confiance à chaque intervention.' },
            ].map((w, i) => (
              <div className="why-card" key={i}>
                <div className="why-icon">{w.icon}</div>
                <h3>{w.title}</h3>
                <p>{w.text}</p>
              </div>
            ))}
          </div>
        </div>

      </div>

      {/* ===== CHIFFRES CLÉS ===== */}
      <div className="numbers-section">
        <div className="wrap">
          <div className="section-title reveal" style={{ color: '#fff' }}>
            <span className="overline" style={{ color: 'var(--accent-light)' }}>En chiffres</span>
            <h2 style={{ color: '#fff' }}>LocaOuvriers en quelques chiffres</h2>
          </div>
          <div className="numbers-grid">
            {[
              { target: stats.reservations, label: 'Réservations réalisées' },
              { target: stats.ouvriers, label: 'Ouvriers actifs' },
              { target: stats.metiers, label: 'Corps de métiers' },
              { target: stats.satisfaction, label: '% de clients satisfaits' },
            ].map((n, i) => (
              <div className="number-item reveal" key={i}>
                <AnimatedCounter target={n.target} />
                <div className="number-label">{n.label}</div>
              </div>
            ))}
          </div>
        </div>
      </div>

      <div className="wrap">
        {/* ===== FAQ ===== */}
        <div className="section">
          <div className="section-title reveal">
            <span className="overline">Vos questions</span>
            <h2>Foire aux questions</h2>
            <p>Tout ce que vous devez savoir avant votre première réservation.</p>
          </div>
          <div className="faq-list">
            {faqs.map((f, i) => <FaqItem key={i} question={f.question} answer={f.answer} />)}
          </div>
        </div>

        {/* ===== CTA FINAL ===== */}
        <div className="cta-section reveal">
          <h2>Prêt à réserver votre ouvrier ?</h2>
          <p>Rejoignez des centaines de clients satisfaits. Créez votre compte en 1 minute et faites votre première réservation dès aujourd'hui.</p>
          <div className="cta-btns">
            {!user && (
              <>
                <Link className="btn" style={{ background: '#fff', color: 'var(--accent)', fontWeight: '700' }} to="/auth/register">Créer un compte gratuit</Link>
                <Link className="btn outline" to="/auth/login">Déjà inscrit ? Se connecter</Link>
              </>
            )}
            {user?.role === 'client' && (
              <Link className="btn" style={{ background: '#fff', color: 'var(--accent)', fontWeight: '700' }} to="/reservation/create">Faire une réservation</Link>
            )}
            {user && user.role !== 'client' && (
              <Link className="btn" style={{ background: '#fff', color: 'var(--accent)', fontWeight: '700' }} to={user.role === 'admin' ? '/admin/dashboard' : '/worker/planning'}>Accéder à mon espace</Link>
            )}
          </div>
        </div>
      </div>

      <Footer />
    </>
  )
}

export default Home
