import {
    Component,
    DestroyRef,
    type ElementRef,
    inject,
    Input,
    input,
    NgZone,
    type OnChanges,
    type OnInit,
    viewChild,
    ChangeDetectionStrategy,
} from '@angular/core';
import {FormControl, FormsModule, ReactiveFormsModule} from '@angular/forms';
import {
    NaturalIconDirective,
    NaturalQueryVariablesManager,
    NaturalSelectComponent,
    NaturalSelectEnumComponent,
} from '@ecodev/natural';
// Format can remove following line, that is required to prevent warnings in console
import {merge} from 'es-toolkit';
import {CountryService} from '../../../countries/services/country.service';
import {
    type CardQuery,
    type CardInput,
    type CountriesQuery,
    type CountriesQueryVariables,
    type InstitutionQuery,
    Site,
} from '../../generated-types';
import {AddressService} from './address.service';
import {SITE} from '../../../app.config';
import {MapApiService} from '../../../view-map/map-api.service';
import {GoogleMap, MapMarker} from '@angular/google-maps';
import {MatIcon} from '@angular/material/icon';
import {CdkAccordion, CdkAccordionItem} from '@angular/cdk/accordion';
import {MatInput} from '@angular/material/input';
import {MatFormField, MatHint, MatLabel} from '@angular/material/form-field';
import {AsyncPipe, DOCUMENT} from '@angular/common';
import {shareReplay, tap} from 'rxjs/operators';

@Component({
    selector: 'app-address',
    imports: [
        AsyncPipe,
        MatFormField,
        MatLabel,
        MatHint,
        MatInput,
        FormsModule,
        NaturalSelectComponent,
        NaturalSelectEnumComponent,
        CdkAccordion,
        CdkAccordionItem,
        MatIcon,
        ReactiveFormsModule,
        GoogleMap,
        MapMarker,
        NaturalIconDirective,
    ],
    templateUrl: './address.component.html',
    styleUrl: './address.component.scss',
    providers: [AddressService, CountryService],
    changeDetection: ChangeDetectionStrategy.Eager,
})
export class AddressComponent implements OnInit, OnChanges {
    private readonly mapApiService = inject(MapApiService);
    private readonly document = inject(DOCUMENT);
    private readonly ngZone = inject(NgZone);
    private readonly addressService = inject(AddressService);
    protected readonly countryService = inject(CountryService);
    private readonly site = inject(SITE);
    private readonly destroyRef = inject(DestroyRef);

    protected readonly googleMapLoaded = this.mapApiService.loaded.pipe(
        tap(() => {
            // load Places Autocomplete
            this.icon = this.getIcon();
            // eslint-disable-next-line @typescript-eslint/no-deprecated
            this.autocomplete = new google.maps.places.Autocomplete(this.inputRef().nativeElement);
            this.moveSuggestionsIntoDialog();
            this.autocomplete.addListener('place_changed', () => {
                this.ngZone.run(() => {
                    this.onPlaceChange();
                });
            });
        }),
        shareReplay(),
    );

    protected readonly inputRef = viewChild.required<ElementRef<HTMLInputElement>>('input');

    /**
     * If true, layouts vertically some side by side elements
     */
    public readonly vertical = input(false);

    /**
     * Prevents fields edition
     */
    @Input() public readonly = false;

    /**
     * If Dilps mode, show everything, otherwise hide some stuff for Tiresias
     */
    public readonly isDilps = input(true);

    /**
     * Only display map and not adresse informations.
     */
    public readonly onlyMap = input(false);

    /**
     * Use an accordion to allow to expand or close the map.
     */
    public readonly allowExpandableMap = input(false);

    /**
     * Object reference is directly modified
     */
    @Input() public model:
        CardQuery['card'] | InstitutionQuery['institution'] | CardQuery['card']['institution'] | CardInput | null =
        null;

    protected formCtrl = new FormControl();

    protected latitude = 44.5918711;
    protected longitude = 4.7176318;
    protected zoom = 2;

    protected icon: google.maps.Symbol | null = null;
    protected readonly mapOptions: google.maps.MapOptions = {
        mapTypeId: this.site === Site.Dilps ? 'roadmap' : 'satellite',
        disableDefaultUI: true,
        zoomControl: true,
        gestureHandling: 'cooperative',
        streetViewControl: true,
        mapTypeControl: true,
        mapTypeControlOptions: {
            // The Google Maps enum is not available yet, so it is the raw value of `ControlPosition.TOP_RIGHT`
            // eslint-disable-next-line @typescript-eslint/no-unsafe-enum-assignment
            position: 11,
        },
        styles: [
            {
                elementType: 'geometry',
                stylers: [
                    {
                        color: '#f5f5f5',
                    },
                ],
            },
            {
                elementType: 'labels.icon',
                stylers: [
                    {
                        visibility: 'off',
                    },
                ],
            },
            {
                elementType: 'labels.text.fill',
                stylers: [
                    {
                        color: '#3c8bc7',
                    },
                ],
            },
            {
                elementType: 'labels.text.stroke',
                stylers: [
                    {
                        color: '#f5f5f5',
                    },
                ],
            },
            {
                featureType: 'administrative.land_parcel',
                elementType: 'labels.text.fill',
                stylers: [
                    {
                        color: '#bdbdbd',
                    },
                ],
            },
            {
                featureType: 'poi',
                elementType: 'geometry',
                stylers: [
                    {
                        color: '#eeeeee',
                    },
                ],
            },
            {
                featureType: 'poi',
                elementType: 'labels.text.fill',
                stylers: [
                    {
                        color: '#3c8bc7',
                    },
                ],
            },
            {
                featureType: 'poi.park',
                elementType: 'geometry',
                stylers: [
                    {
                        color: '#e5e5e5',
                    },
                ],
            },
            {
                featureType: 'poi.park',
                elementType: 'labels.text.fill',
                stylers: [
                    {
                        color: '#9e9e9e',
                    },
                ],
            },
            {
                featureType: 'road',
                elementType: 'geometry',
                stylers: [
                    {
                        color: '#ffffff',
                    },
                ],
            },
            {
                featureType: 'road.arterial',
                elementType: 'labels.text.fill',
                stylers: [
                    {
                        color: '#757575',
                    },
                ],
            },
            {
                featureType: 'road.highway',
                elementType: 'geometry',
                stylers: [
                    {
                        color: '#dadada',
                    },
                ],
            },
            {
                featureType: 'road.highway',
                elementType: 'labels.text.fill',
                stylers: [
                    {
                        color: '#616161',
                    },
                ],
            },
            {
                featureType: 'road.local',
                elementType: 'labels.text.fill',
                stylers: [
                    {
                        color: '#9e9e9e',
                    },
                ],
            },
            {
                featureType: 'transit.line',
                elementType: 'geometry',
                stylers: [
                    {
                        color: '#e5e5e5',
                    },
                ],
            },
            {
                featureType: 'transit.station',
                elementType: 'geometry',
                stylers: [
                    {
                        color: '#eeeeee',
                    },
                ],
            },
            {
                featureType: 'water',
                elementType: 'geometry',
                stylers: [
                    {
                        color: '#3c8bc7',
                    },
                ],
            },
            {
                featureType: 'water',
                elementType: 'labels.text.fill',
                stylers: [
                    {
                        color: '#9e9e9e',
                    },
                ],
            },
        ],
    };
    protected countries: CountriesQuery['countries']['items'][0][] = [];
    // eslint-disable-next-line @typescript-eslint/no-deprecated
    private autocomplete: google.maps.places.Autocomplete | null = null;

    public ngOnChanges(): void {
        if (this.model?.latitude && this.model.longitude) {
            this.latitude = this.model.latitude;
            this.longitude = this.model.longitude;
        }
    }

    public ngOnInit(): void {
        const qvm = new NaturalQueryVariablesManager<CountriesQueryVariables>();
        qvm.set('pagination', {pagination: {pageSize: 9999}});

        this.countryService.getAll(qvm).subscribe(countries => (this.countries = countries.items));

        if (this.model?.latitude && this.model.longitude) {
            this.latitude = this.model.latitude;
            this.longitude = this.model.longitude;
            this.zoom = 12;
        }
    }

    /**
     * Dialogs are in the browser top layer, so the suggestions that Google appends to the body would stay behind them
     *
     * Not needed anymore once migrated to the new `PlaceAutocompleteElement`, which shows its suggestions within itself
     */
    private moveSuggestionsIntoDialog(): void {
        const dialog = this.inputRef().nativeElement.closest('[popover]');
        if (!dialog) {
            return;
        }

        const observer = new MutationObserver(mutations => {
            for (const mutation of mutations) {
                for (const node of mutation.addedNodes) {
                    if (node instanceof HTMLElement && node.classList.contains('pac-container')) {
                        node.style.pointerEvents = 'auto';
                        dialog.append(node);
                        observer.disconnect();
                        return;
                    }
                }
            }
        });
        observer.observe(this.document.body, {childList: true});
        this.destroyRef.onDestroy(() => observer.disconnect());
    }

    protected updateSearch(): void {
        const address = this.getAddressAsString();
        this.formCtrl.setValue(address);
    }

    protected search(): void {
        this.updateSearch();
        this.inputRef().nativeElement.focus(); // focus in input to open google suggestions
    }

    protected onPlaceChange(): void {
        const place: google.maps.places.PlaceResult = this.autocomplete!.getPlace();

        // verify result
        if (!place?.geometry) {
            return;
        }

        // set latitude, longitude and zoom
        this.latitude = place.geometry.location!.lat();
        this.longitude = place.geometry.location!.lng();
        this.zoom = 15;

        merge(this.model!, this.addressService.buildAddress(place));
    }

    protected onMarkerDrag(ev: google.maps.MapMouseEvent): void {
        this.latitude = ev.latLng!.lat();
        this.longitude = ev.latLng!.lng();

        this.model!.latitude = this.latitude;
        this.model!.longitude = this.longitude;

        const geocoder = new google.maps.Geocoder();
        geocoder.geocode(
            {
                location: {
                    lat: this.latitude,
                    lng: this.longitude,
                },
            },
            places => {
                const address = this.addressService.buildAddress(places![0], false);
                merge(this.model!, address);
                this.model!.country = this.countries.find(c => c.code === address.countryIso2); // change reference
                this.updateSearch();
            },
        );
    }

    private getIcon(color = '#ff9800'): google.maps.Symbol {
        const iconSize = 48;
        const icon: google.maps.Symbol = {
            path:
                'M24 4c-7.73 0-14 6.27-14 14 0 10.5 14 26 14 26s14-15.5 14-26c0-7.73-6.27-14-14-14zm0 ' +
                '19c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5z',
            fillOpacity: 1,
            strokeWeight: 0,
            scale: 1,
        };

        icon.anchor = new google.maps.Point(iconSize / 2, iconSize);
        icon.fillColor = color;

        return icon;
    }

    private getAddressAsString(): string {
        const address = [
            this.model!.street,
            this.model!.postcode,
            this.model!.locality,
            this.model!.country ? this.model!.country.name : this.model!.country,
        ];
        return address.filter(v => !!v).join(', ');
    }

    protected recenter(): void {
        this.latitude = this.model!.latitude!;
        this.longitude = this.model!.longitude!;
    }
}
