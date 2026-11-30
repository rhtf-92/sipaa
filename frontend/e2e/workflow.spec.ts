import { expect, test, type Page } from '@playwright/test';

async function login(page: Page, role: 'admin' | 'student') {
    await page.goto('/login');
    await page.getByLabel('Correo electrónico').fill(role + '@fixture.test');
    await page.getByLabel('Contraseña').fill('SIPAA-test-' + role + '!');
    await page.getByRole('button', { name: 'Iniciar sesión' }).click();
    await expect(page.getByRole('heading', { name: /Bienvenido/ })).toBeVisible();
}

async function submit(page: Page) {
    await page.getByRole('dialog').getByRole('button', { name: 'Guardar' }).click();
    await expect(page.getByRole('dialog')).toBeHidden();
}

test('session and direct navigation respect role restrictions', async ({ page }) => {
    await page.goto('/evaluacion/cierres');
    await expect(page).toHaveURL('/login');
    await login(page, 'student');
    await page.reload();
    await expect(page.getByRole('heading', { name: /Bienvenido/ })).toBeVisible();
    expect(await page.evaluate(() => localStorage.getItem('token'))).toBeNull();
    await page.goto('/evaluacion/cierres');
    await expect(page.getByRole('alert')).toHaveText('No tiene acceso a esta página.');
    await expect(page.getByRole('link', { name: 'Cierre Periodo' })).toHaveCount(0);
    await page.getByRole('button', { name: /Cerrar [Ss]esión/ }).first().click();
    await expect(page).toHaveURL('/login');
});

test('remote selectors reach records after the first 100 and preserve the selected value', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admision/postulantes');
    await page.getByRole('button', { name: 'Nuevo registro' }).click();
    const dialog = page.getByRole('dialog');
    const program = dialog.getByLabel('Programa', { exact: true });
    const next = dialog.getByRole('button', { name: 'Página siguiente de programa' });
    await expect(program.getByRole('option', { name: 'Programa de catálogo 105' })).toHaveCount(0);

    for (let index = 1; index <= 5; index++) {
        await next.click();
        await expect(dialog.getByText('Página ' + (index + 1) + ' de 6', { exact: true })).toBeVisible();
    }
    await program.selectOption({ label: 'Programa de catálogo 105' });
    const selected = await program.inputValue();

    const search = dialog.getByRole('searchbox', { name: 'Buscar programa' });
    await search.fill('PILOTO-001');
    await search.press('Enter');
    await expect(program.getByRole('option', { name: 'Programa de catálogo 001' })).toHaveCount(1);
    await expect(program.getByRole('option')).toHaveCount(3);
    await expect(program).toHaveValue(selected);
    await expect(dialog).toBeVisible();
});

test('registrar admisión, matrícula, evaluación y cierre con la API real', async ({ page }) => {
    await login(page, 'admin');
    await page.goto('/admision/postulantes');
    const createApplicant = page.getByRole('button', { name: 'Nuevo registro' });
    await createApplicant.click();
    await expect(page.getByRole('dialog')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(createApplicant).toBeFocused();
    await createApplicant.click();
    await page.getByLabel('Proceso', { exact: true }).selectOption({ label: 'Proceso de prueba' });
    await page.getByLabel('Programa', { exact: true }).selectOption({ label: 'Computación de prueba' });
    await page.getByLabel('Modalidad', { exact: true }).selectOption({ label: 'Modalidad de prueba' });
    await page.getByLabel('Sede', { exact: true }).selectOption({ label: 'Sede de prueba' });
    await page.getByLabel('Turno', { exact: true }).selectOption({ label: 'Mañana de prueba' });
    await page.getByLabel('Nombres', { exact: true }).fill('Ana');
    await page.getByLabel('Apellido paterno').fill('Verificación');
    await page.getByLabel('Apellido materno').fill('E2E');
    await page.getByLabel('Número de documento').fill('00000111');
    await page.getByLabel('Fecha de nacimiento').fill('2000-01-01');
    await page.getByLabel('Sexo', { exact: true }).selectOption('F');
    await page.getByLabel('Correo electrónico').fill('verification@fixture.test');
    await submit(page);

    const applicant = page.getByRole('row', { name: /Verificación/ });
    await applicant.getByRole('button', { name: 'Cambiar estado' }).click();
    await page.getByLabel('Estado', { exact: true }).selectOption('Ingresante');
    await submit(page);
    await applicant.getByRole('button', { name: 'Registrar como estudiante' }).click();
    await submit(page);

    await page.goto('/matricula/matriculas');
    await page.getByRole('button', { name: 'Nuevo registro' }).click();
    await page.getByLabel('Estudiante', { exact: true }).selectOption({ label: 'Verificación E2E, Ana' });
    await page.getByLabel('Periodo lectivo', { exact: true }).selectOption({ label: 'Año de prueba' });
    await page.getByLabel('Periodo de clase', { exact: true }).selectOption({ label: 'Semestre de prueba' });
    await page.getByLabel('Turno', { exact: true }).selectOption({ label: 'Mañana de prueba' });
    await page.getByLabel('Sección').fill('A');
    await page.getByLabel('Fecha de matrícula').fill('2026-02-01');
    await submit(page);

    const enrollment = page.getByRole('row', { name: /Verificación/ });
    await enrollment.getByRole('button', { name: 'Agregar unidad' }).click();
    await page.getByLabel('Unidad didáctica', { exact: true }).selectOption({ label: 'Matemática de prueba' });
    await submit(page);
    await enrollment.getByRole('button', { name: 'Cambiar estado' }).click();
    await page.getByLabel('Estado', { exact: true }).selectOption('Matriculado');
    await submit(page);

    await page.goto('/evaluacion/evaluaciones');
    await page.getByRole('button', { name: 'Nuevo registro' }).click();
    await page.getByLabel('Periodo de clase', { exact: true }).selectOption({ label: 'Semestre de prueba' });
    await page.getByLabel('Unidad didáctica', { exact: true }).selectOption({ label: 'Matemática de prueba' });
    await page.getByLabel('Docente', { exact: true }).selectOption({ index: 1 });
    await page.getByLabel('Código').fill('E2E');
    await page.getByLabel('Nombre').fill('Evaluación de prueba');
    await page.getByLabel('Tipo', { exact: true }).selectOption('Examen');
    await page.getByLabel('Fecha programada').fill('2026-02-02');
    await submit(page);
    await page.getByRole('row', { name: /Evaluación de prueba/ }).getByRole('button', { name: 'Cambiar estado' }).click();
    await page.getByLabel('Estado', { exact: true }).selectOption('EnCurso');
    await submit(page);

    await page.goto('/evaluacion/notas');
    await page.getByRole('row', { name: /Verificación/ }).getByRole('button', { name: 'Registrar nota' }).click();
    await page.getByLabel('Nota', { exact: true }).fill('16');
    await submit(page);
    await page.getByRole('button', { name: 'Notas finales' }).click();
    await page.getByRole('button', { name: 'Calcular notas' }).click();
    await page.getByLabel('Matrícula', { exact: true }).selectOption({ index: 1 });
    await page.getByLabel('Periodo de clase', { exact: true }).selectOption({ label: 'Semestre de prueba' });
    await submit(page);
    await page.getByRole('button', { name: 'Cerrar nota' }).click();
    await submit(page);

    await page.goto('/evaluacion/cierres');
    await page.getByRole('button', { name: 'Iniciar cierre' }).click();
    await page.getByLabel('Periodo de clase', { exact: true }).selectOption({ label: 'Semestre de prueba' });
    await page.getByLabel('Programa', { exact: true }).selectOption({ label: 'Computación de prueba' });
    await page.getByLabel('Sección').fill('A');
    await submit(page);
    await page.getByRole('button', { name: 'Procesar cierre' }).click();
    await submit(page);
    await expect(page.getByRole('row', { name: /Semestre de prueba/ })).toContainText('Cerrado');

    await page.goto('/reportes');
    await expect(page.getByRole('heading', { name: 'Evaluación', exact: true })).toBeVisible();
    await expect(page.getByText('16.40', { exact: true })).toBeVisible();
});
