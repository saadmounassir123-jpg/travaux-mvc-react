variable "application" {
  default = "travaux-mvc-react"
}

variable "environnements" {
  default = {
    dev  = "http://localhost:5173"
    test = "http://staging.saad.com"
    prod = "http://www.saad.com"
  }
}

resource "local_file" "config" {
  for_each = var.environnements
  filename = "${path.module}/config/${each.key}.json"
  content = jsonencode({
    application   = var.application
    environnement = each.key
    url           = each.value
  })
}

output "fichiers_crees" {
  value = [for f in local_file.config : f.filename]
}