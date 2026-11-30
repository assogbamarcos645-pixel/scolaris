import { AxiosResponse } from 'axios';

/**
 * Déclenche le téléchargement d'un fichier binaire / blob en extrayant le nom du fichier depuis l'en-tête Content-Disposition.
 */
export function downloadBlob(response: AxiosResponse<Blob>, fallbackFilename: string): void {
  const contentDisposition = response.headers['content-disposition'] || response.headers['Content-Disposition'];
  let filename = fallbackFilename;

  if (contentDisposition) {
    const filenameMatch = contentDisposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
    if (filenameMatch && filenameMatch[1]) {
      filename = filenameMatch[1].replace(/['"]/g, '').trim();
    }
  }

  const url = window.URL.createObjectURL(new Blob([response.data]));
  const link = document.createElement('a');
  link.href = url;
  link.setAttribute('download', filename);
  document.body.appendChild(link);
  link.click();
  link.remove();
  window.URL.revokeObjectURL(url);
}
