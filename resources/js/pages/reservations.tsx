import { Head, router } from '@inertiajs/react';
import {
    Alert,
    Box,
    Chip,
    Container,
    MenuItem,
    Select,
    Stack,
    Typography,
} from '@mui/material';
import type { SelectChangeEvent } from '@mui/material';
import BookCatalogTable from '@/components/reservations/BookCatalogTable';
import StaffReservationsTable from '@/components/reservations/StaffReservationsTable';
import type { StaffReservationAction } from '@/components/reservations/StaffReservationsTable';
import StudentReservationsTable from '@/components/reservations/StudentReservationsTable';
import { StarterKitMuiThemeProvider } from '@/theme/muiStarterKitTheme';
import type { ReservationsPageProps } from '@/types/reservation';

const Reservations = (props: ReservationsPageProps) => {
    const { mode, school, schools, reservations, filters, errors } = props;

    const navigate = (
        overrides: Record<string, string | number | undefined>,
    ) => {
        router.get(
            '/reservations',
            {
                school_id: school.id,
                search: filters.search || undefined,
                status: filters.status || undefined,
                books_per_page:
                    props.mode === 'student' ? props.books.per_page : undefined,
                reservations_per_page: reservations.per_page,
                ...overrides,
            },
            {
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const handleSchoolChange = (event: SelectChangeEvent<number>) => {
        router.get(
            '/reservations',
            { school_id: Number(event.target.value) },
            { replace: true },
        );
    };

    const handleReserve = (bookId: number) => {
        router.post(
            '/reservations',
            {
                book_id: bookId,
                school_id: school.id,
            },
            { preserveScroll: true },
        );
    };

    const handleCancel = (reservationId: number) => {
        router.patch(
            `/reservations/${reservationId}/cancel`,
            { school_id: school.id },
            { preserveScroll: true },
        );
    };

    const handleStaffAction = (
        reservationId: number,
        action: StaffReservationAction,
    ) => {
        router.patch(
            `/reservations/${reservationId}/${action}`,
            { school_id: school.id },
            { preserveScroll: true },
        );
    };

    const errorMessage = errors?.book_id ?? errors?.reservation ?? null;

    return (
        <StarterKitMuiThemeProvider>
            <Head title="Book Reservations" />
            <Container maxWidth="lg" sx={{ py: 4 }}>
                <Box
                    sx={{
                        display: 'flex',
                        flexDirection: { xs: 'column', sm: 'row' },
                        justifyContent: 'space-between',
                        alignItems: { xs: 'stretch', sm: 'center' },
                        gap: 2,
                        mb: 3,
                    }}
                >
                    <Box>
                        <Typography variant="h5" sx={{ fontWeight: 700 }}>
                            {mode === 'staff'
                                ? 'Manage Book Reservations'
                                : 'Book Reservations'}
                        </Typography>
                        <Typography variant="body2" color="text.secondary">
                            {school.name} ({school.code})
                            {school.organization_name
                                ? ` · ${school.organization_name}`
                                : ''}
                        </Typography>
                    </Box>

                    {schools.length > 1 ? (
                        <Select
                            size="small"
                            value={school.id}
                            onChange={handleSchoolChange}
                            sx={{ minWidth: { sm: 240 } }}
                            inputProps={{ 'aria-label': 'Select school' }}
                        >
                            {schools.map((item) => (
                                <MenuItem key={item.id} value={item.id}>
                                    {item.name} ({item.code})
                                </MenuItem>
                            ))}
                        </Select>
                    ) : (
                        <Chip
                            label={school.code}
                            size="small"
                            sx={{ fontWeight: 600, alignSelf: 'flex-start' }}
                        />
                    )}
                </Box>

                {errorMessage && (
                    <Alert severity="error" sx={{ mb: 3, borderRadius: 2 }}>
                        {errorMessage}
                    </Alert>
                )}

                {props.mode === 'staff' ? (
                    <StaffReservationsTable
                        reservations={props.reservations}
                        search={filters.search}
                        statusFilter={filters.status}
                        onSearch={(term) =>
                            navigate({
                                search: term || undefined,
                                reservations_page: 1,
                            })
                        }
                        onStatusFilterChange={(status) =>
                            navigate({
                                status: status || undefined,
                                reservations_page: 1,
                            })
                        }
                        onAction={handleStaffAction}
                        onPageChange={(page) =>
                            navigate({ reservations_page: page })
                        }
                        onRowsPerPageChange={(perPage) =>
                            navigate({
                                reservations_per_page: perPage,
                                reservations_page: 1,
                            })
                        }
                    />
                ) : (
                    <Stack spacing={3}>
                        <StudentReservationsTable
                            reservations={props.reservations}
                            statusFilter={filters.status}
                            onStatusFilterChange={(status) =>
                                navigate({
                                    status: status || undefined,
                                    reservations_page: 1,
                                })
                            }
                            onCancel={handleCancel}
                            onPageChange={(page) =>
                                navigate({ reservations_page: page })
                            }
                            onRowsPerPageChange={(perPage) =>
                                navigate({
                                    reservations_per_page: perPage,
                                    reservations_page: 1,
                                })
                            }
                        />

                        <BookCatalogTable
                            books={props.books}
                            search={filters.search}
                            onSearch={(term) =>
                                navigate({
                                    search: term || undefined,
                                    books_page: 1,
                                })
                            }
                            onReserve={handleReserve}
                            onPageChange={(page) =>
                                navigate({ books_page: page })
                            }
                            onRowsPerPageChange={(perPage) =>
                                navigate({
                                    books_per_page: perPage,
                                    books_page: 1,
                                })
                            }
                        />
                    </Stack>
                )}
            </Container>
        </StarterKitMuiThemeProvider>
    );
};

Reservations.layout = {
    breadcrumbs: [
        {
            title: 'Book Reservations',
            href: '/reservations',
        },
    ],
};

export default Reservations;
