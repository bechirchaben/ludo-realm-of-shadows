/**
 * Exécute une action sans laisser son erreur interrompre la suite : elle est
 * signalée juste après, comme n'importe quelle erreur non attrapée (console,
 * événement « error » de window).
 *
 * Utile pour le code des applications appelé en série par le framework : un
 * composant dont willUnmount échoue ne doit pas empêcher les autres de se
 * nettoyer.
 */
export default function runSafely(action) {
  try {
    action();
  } catch (error) {
    queueMicrotask(() => {
      throw error;
    });
  }
}
