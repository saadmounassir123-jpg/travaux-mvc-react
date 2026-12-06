import { Link } from 'react-router-dom'

// Composant Footer – pied de page identique à l'original PHP
function Footer() {
  return (
    <footer>
      <div className="wrap">
        <div className="footer-grid">
          <div className="footer-brand">
            <div className="footer-logo">LOCA<span>OUVRIERS</span></div>
            <p>Votre partenaire de confiance pour la location d'ouvriers qualifiés à la journée. Jardinier, plombier, électricien, peintre et plus encore — des professionnels salariés de notre entreprise.</p>
          </div>
          <div className="footer-col">
            <h4>Services</h4>
            <Link to="/">Nos métiers</Link>
            <Link to="/auth/register">S'inscrire</Link>
            <Link to="/reservation/create">Réserver</Link>
            <Link to="/auth/login">Mon compte</Link>
          </div>
          <div className="footer-col">
            <h4>Métiers</h4>
            <p>🌿 Jardiniers</p>
            <p>🔧 Plombiers</p>
            <p>⚡ Électriciens</p>
            <p>🎨 Peintres</p>
            <p>🛡️ Agents de sécurité</p>
          </div>
          <div className="footer-col">
            <h4>Contact</h4>
            <p>📍 Casablanca, Maroc</p>
            <p>📞 +212 5 22 00 00 00</p>
            <p>✉️ contact@locaouvriers.ma</p>
            <p>🕐 Lun–Sam : 8h–20h</p>
          </div>
        </div>
        <div className="footer-bottom">
          <span>© {new Date().getFullYear()} LocaOuvriers – Tous droits réservés</span>
          <span>Location d'ouvriers à la journée – Maroc</span>
        </div>
      </div>
    </footer>
  )
}

export default Footer
